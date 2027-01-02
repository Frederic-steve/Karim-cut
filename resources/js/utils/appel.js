import { reactive } from 'vue';
import { api, messageErreur } from '@/utils/messagerie';
import { disponible, ecouter } from '@/utils/temps-reel';

/**
 * Appel audio WebRTC (etat partage par toute l'application).
 *
 * Laravel autorise et relaie la signalisation ; le son passe directement
 * entre les deux appareils (STUN/TURN fournis par le serveur).
 *
 * phase : 'repos' | 'sortant' | 'entrant' | 'connexion' | 'en_cours' | 'fin'
 */
export const appel = reactive({
    phase: 'repos',
    infos: null,
    muet: false,
    debut: null,
    message: '',
});

let pc = null;
let flux = null;
let audioDistant = null;
let configuration = null;
let candidatsEnAttente = [];
let delaiSonnerie = null;
let delaiCoupure = null;
let sonnerie = null;
let desabonner = null;

/** Journal de diagnostic, active par localStorage.setItem('kc-debug-appel', '1'). */
function journal(...elements) {
    try {
        if (window.localStorage.getItem('kc-debug-appel')) console.warn('[appel]', ...elements);
    } catch {
        // Stockage indisponible.
    }
}

const MEDIA_AUDIO = { audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true }, video: false };

export function appelsDisponibles() {
    return disponible() && typeof window.RTCPeerConnection !== 'undefined' && Boolean(navigator.mediaDevices?.getUserMedia);
}

/** A appeler une fois par la mise en page : ecoute des appels entrants. */
export function initialiserAppels(userId) {
    if (desabonner || !userId || !disponible()) {
        return;
    }

    desabonner = ecouter(`utilisateur.${userId}`, {
        'appel.entrant': ({ appel: infos }) => {
            journal('entrant', infos.id, 'phase', appel.phase);
            // Cet onglet est deja occupe : on ignore (le serveur refuse deja
            // deux appels simultanes ; un autre onglet peut decrocher).
            if (appel.phase !== 'repos' && appel.phase !== 'fin') {
                return;
            }

            appel.infos = infos;
            appel.phase = 'entrant';
            appel.message = '';
            jouerSonnerie();
        },
        'appel.accepte': async ({ appel: infos }) => {
            journal('accepte', infos.id, 'sortant', infos.sortant);

            // Cote appele : l'appel a ete pris dans un autre onglet ou appareil.
            if (!infos.sortant) {
                if (appel.phase === 'entrant' && appel.infos?.id === infos.id) {
                    arreterSonnerie();
                    appel.phase = 'repos';
                    appel.infos = null;
                }

                return;
            }

            if (appel.infos?.id !== infos.id) return;
            appel.infos = infos;
            appel.phase = 'connexion';
            window.clearTimeout(delaiSonnerie);
            await creerConnexion();
            const offre = await pc.createOffer();
            await pc.setLocalDescription(offre);
            signaler('offre', { type: offre.type, sdp: offre.sdp }).catch(() => terminer('erreur'));
        },
        'appel.signal': async ({ appel_id: id, type, donnees }) => {
            journal('signal recu', type, id, 'pc', Boolean(pc));
            if (appel.infos?.id !== id || !pc) return;

            try {
                if (type === 'offre') {
                    await pc.setRemoteDescription(sdpComplete(donnees));
                    await viderCandidats();
                    const reponse = await pc.createAnswer();
                    await pc.setLocalDescription(reponse);
                    await signaler('reponse', { type: reponse.type, sdp: reponse.sdp });
                } else if (type === 'reponse') {
                    await pc.setRemoteDescription(sdpComplete(donnees));
                    await viderCandidats();
                } else if (type === 'candidat') {
                    if (pc.remoteDescription) {
                        await pc.addIceCandidate(donnees);
                    } else {
                        candidatsEnAttente.push(donnees);
                    }
                }
            } catch (erreur) {
                journal('echec signal', type, erreur?.message);
                terminer('erreur');
            }
        },
        'appel.termine': ({ appel: infos }) => {
            journal('termine', infos.id, infos.statut);
            if (appel.infos?.id !== infos.id) return;
            appel.infos = infos;
            nettoyer();
            appel.phase = 'fin';
            appel.message = infos.statut;
            fermerApres();
        },
    });
}

/** Envoi de signalisation avec nouvel essai (coupure breve, serveur occupe). */
async function signaler(type, donnees, essais = 3) {
    for (let essai = 1; ; essai++) {
        try {
            return await api.appels.signal(appel.infos.id, type, donnees);
        } catch (erreur) {
            const statut = erreur?.response?.status;
            journal('echec envoi', type, statut, 'essai', essai);

            // 409 / 403 / 422 : l'appel n'existe plus ou la demande est refusee.
            if (essai >= essais || (statut && statut < 500 && statut !== 429)) throw erreur;
            await new Promise((r) => window.setTimeout(r, 400 * essai));
        }
    }
}

/** Une description SDP se termine toujours par un retour a la ligne. */
function sdpComplete(donnees) {
    return donnees?.sdp && !donnees.sdp.endsWith('\r\n') ? { ...donnees, sdp: `${donnees.sdp.trimEnd()}\r\n` } : donnees;
}

async function chargerConfiguration() {
    if (!configuration) {
        configuration = (await api.appels.configuration()).data;
    }

    return configuration;
}

async function ouvrirMicro() {
    flux = await navigator.mediaDevices.getUserMedia(MEDIA_AUDIO);
}

async function creerConnexion() {
    const config = await chargerConfiguration();
    pc = new RTCPeerConnection({ iceServers: config.ice_servers });
    flux?.getTracks().forEach((piste) => pc.addTrack(piste, flux));

    pc.onicecandidate = ({ candidate }) => {
        if (candidate && appel.infos) {
            signaler('candidat', candidate.toJSON()).catch(() => {});
        }
    };

    pc.ontrack = ({ streams }) => {
        if (!audioDistant) {
            audioDistant = new Audio();
            audioDistant.autoplay = true;
        }

        audioDistant.srcObject = streams[0];
        audioDistant.play().catch(() => {});
    };

    pc.onconnectionstatechange = () => {
        const etat = pc?.connectionState;
        journal('connexion', etat, 'ice', pc?.iceConnectionState);

        if (etat === 'connected') {
            window.clearTimeout(delaiCoupure);
            appel.phase = 'en_cours';
            appel.debut ??= Date.now();
            appel.message = '';
        } else if (etat === 'disconnected') {
            // Coupure reseau : 15 s pour se retablir avant de raccrocher.
            appel.message = 'reconnexion';
            delaiCoupure = window.setTimeout(() => raccrocher(), 15000);
        } else if (etat === 'failed') {
            terminer('erreur');
        }
    };
}

async function viderCandidats() {
    for (const candidat of candidatsEnAttente) {
        await pc.addIceCandidate(candidat).catch(() => {});
    }

    candidatsEnAttente = [];
}

/** Appel sortant depuis une conversation. */
export async function appeler(commandeId, interlocuteur) {
    if (appel.phase !== 'repos' && appel.phase !== 'fin') return;

    appel.phase = 'sortant';
    appel.infos = { interlocuteur, commande_id: commandeId };
    appel.message = 'micro';
    appel.muet = false;
    appel.debut = null;

    try {
        await ouvrirMicro();
    } catch (erreur) {
        appel.phase = 'fin';
        appel.message = erreur?.name === 'NotAllowedError' ? 'micro_refuse' : 'micro_indisponible';
        fermerApres();

        return;
    }

    try {
        const { data } = await api.appels.demarrer(commandeId);
        appel.infos = data.appel;
        appel.message = '';
        const config = await chargerConfiguration();
        delaiSonnerie = window.setTimeout(() => raccrocher(), config.sonnerie_secondes * 1000);
    } catch (erreur) {
        nettoyer();
        appel.phase = 'fin';
        appel.message = messageErreur(erreur, 'erreur');
        fermerApres();
    }
}

export async function accepter() {
    if (appel.phase !== 'entrant') return;
    arreterSonnerie();
    appel.phase = 'connexion';

    try {
        await ouvrirMicro();
    } catch (erreur) {
        appel.message = erreur?.name === 'NotAllowedError' ? 'micro_refuse' : 'micro_indisponible';
        refuser();

        return;
    }

    try {
        await creerConnexion();
        const { data } = await api.appels.accepter(appel.infos.id);
        appel.infos = data.appel;
    } catch (erreur) {
        nettoyer();
        appel.phase = 'fin';
        appel.message = messageErreur(erreur, 'erreur');
        fermerApres();
    }
}

export function refuser() {
    arreterSonnerie();

    if (appel.infos?.id) api.appels.refuser(appel.infos.id).catch(() => {});
    nettoyer();
    appel.phase = 'fin';
    appel.message ||= 'refuse';
    fermerApres();
}

export function raccrocher() {
    if (appel.infos?.id) api.appels.raccrocher(appel.infos.id).catch(() => {});
    nettoyer();
    appel.phase = 'fin';
    appel.message = appel.debut ? 'termine' : 'annule';
    fermerApres();
}

function terminer(motif) {
    journal('terminer', motif);
    if (appel.infos?.id) api.appels.raccrocher(appel.infos.id).catch(() => {});
    nettoyer();
    appel.phase = 'fin';
    appel.message = motif;
    fermerApres();
}

export function basculerMicro() {
    appel.muet = !appel.muet;
    flux?.getAudioTracks().forEach((piste) => { piste.enabled = !appel.muet; });
}

function nettoyer() {
    arreterSonnerie();
    window.clearTimeout(delaiSonnerie);
    window.clearTimeout(delaiCoupure);
    flux?.getTracks().forEach((piste) => piste.stop());
    flux = null;
    pc?.close();
    pc = null;
    candidatsEnAttente = [];

    if (audioDistant) {
        audioDistant.srcObject = null;
    }
}

function fermerApres() {
    window.setTimeout(() => {
        if (appel.phase === 'fin') {
            appel.phase = 'repos';
            appel.infos = null;
            appel.debut = null;
            appel.message = '';
        }
    }, 2500);
}

/** Sonnerie discrete generee (aucun fichier a charger). */
function jouerSonnerie() {
    try {
        const Contexte = window.AudioContext || window.webkitAudioContext;
        const ctx = new Contexte();
        const bip = () => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.frequency.value = 660;
            gain.gain.setValueAtTime(0.0001, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.15, ctx.currentTime + 0.05);
            gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.6);
            osc.connect(gain).connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.65);
        };
        bip();
        sonnerie = { ctx, minuterie: window.setInterval(bip, 1800) };
    } catch {
        sonnerie = null;
    }

    navigator.vibrate?.([300, 200, 300]);
}

function arreterSonnerie() {
    if (sonnerie) {
        window.clearInterval(sonnerie.minuterie);
        sonnerie.ctx.close().catch(() => {});
        sonnerie = null;
    }
}
