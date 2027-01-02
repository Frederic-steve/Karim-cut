import { socketId } from '@/utils/temps-reel';

/**
 * Appels JSON a la messagerie (routes/messagerie.php). L'en-tete X-Socket-ID
 * evite de recevoir en temps reel ses propres envois.
 */
function entetes() {
    const id = socketId();

    return id ? { 'X-Socket-ID': id } : {};
}

export const api = {
    conversations: (q = '') => window.axios.get(route('messagerie.conversations'), { params: q ? { q } : {} }),
    messages: (commande, avant = null) => window.axios.get(route('messagerie.messages', commande), { params: avant ? { avant } : {} }),
    envoyer: (commande, donnees, surProgression) => window.axios.post(route('messagerie.envoyer', commande), donnees, {
        headers: entetes(),
        onUploadProgress: (e) => surProgression?.(e.total ? Math.round((e.loaded / e.total) * 100) : null),
    }),
    modifier: (message, contenu) => window.axios.patch(route('messagerie.modifier', message), { contenu }, { headers: entetes() }),
    lire: (commande) => window.axios.post(route('messagerie.lire', commande), {}, { headers: entetes() }),
    epingler: (commande, epinglee) => window.axios.post(route('messagerie.epingler', commande), { epinglee }),
    appels: {
        configuration: () => window.axios.get(route('messagerie.appels.configuration')),
        enCours: () => window.axios.get(route('messagerie.appels.en-cours')),
        demarrer: (commande) => window.axios.post(route('messagerie.appels.demarrer', commande)),
        accepter: (appel) => window.axios.post(route('messagerie.appels.accepter', appel)),
        refuser: (appel) => window.axios.post(route('messagerie.appels.refuser', appel)),
        raccrocher: (appel) => window.axios.post(route('messagerie.appels.raccrocher', appel)),
        signal: (appel, type, donnees) => window.axios.post(route('messagerie.appels.signal', appel), { type, donnees }),
    },
};

/** Message d'erreur lisible a partir d'une reponse axios. */
export function messageErreur(erreur, repli) {
    const donnees = erreur?.response?.data;

    if (donnees?.errors) {
        const premier = Object.values(donnees.errors)[0];

        return Array.isArray(premier) ? premier[0] : String(premier);
    }

    if (erreur?.response?.status === 413) {
        return repli;
    }

    return donnees?.message || repli;
}

/** Duree mm:ss. */
export function duree(secondes) {
    const total = Math.max(0, Math.round(Number(secondes) || 0));

    return `${Math.floor(total / 60)}:${String(total % 60).padStart(2, '0')}`;
}

/** Taille lisible (ko, Mo). */
export function taille(octets) {
    const n = Number(octets) || 0;

    return n >= 1048576 ? `${(n / 1048576).toFixed(1).replace('.', ',')} Mo` : `${Math.max(1, Math.round(n / 1024))} ko`;
}

/** Identifiant unique d'un envoi (anti-doublon cote serveur). */
export function uuid() {
    if (window.crypto?.randomUUID) {
        return window.crypto.randomUUID();
    }

    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (Math.random() * 16) | 0;

        return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16);
    });
}
