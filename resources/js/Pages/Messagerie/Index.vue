<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowLeft, Bell, MessageCircle, Phone, Pin, PinOff, Search } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import KcAvatar from '@/Components/KcAvatar.vue';
import KcBulleMessage from '@/Components/Messagerie/KcBulleMessage.vue';
import KcComposeur from '@/Components/Messagerie/KcComposeur.vue';
import KcVisionneuse from '@/Components/Messagerie/KcVisionneuse.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import { appel, appeler, appelsDisponibles } from '@/utils/appel';
import { t } from '@/utils/i18n';
import { api, duree, messageErreur, uuid } from '@/utils/messagerie';
import { connecte, ecouter, presence } from '@/utils/temps-reel';
import { pushToast } from '@/utils/toaster';

/**
 * Messagerie a deux colonnes, inspiree de WhatsApp Web : conversations a
 * gauche, fil a droite (plein ecran sur telephone). Synchronisation en temps
 * reel par Reverb, avec repli sur une actualisation periodique.
 */
const props = defineProps({
    conversations: Object,
    role: String,
    commandeOuverte: { type: Number, default: null },
    moi: { type: Object, required: true },
    limites: { type: Object, required: true },
});

const liste = ref([]);
const chargementListe = ref(true);
const recherche = ref('');
const ouverte = ref(props.commandeOuverte);
const conversation = ref(null);
const messages = ref([]);
const appels = ref([]);
const plusAnciens = ref(false);
const chargementFil = ref(false);
const chargementHistorique = ref(false);
const enLigne = ref(false);
const fil = ref(null);
const composeur = ref(null);
const nouveauxEnBas = ref(0);
const visionneuse = ref(null);
const permissionNotif = ref(typeof Notification !== 'undefined' ? Notification.permission : 'unsupported');

const commandesRoute = props.role === 'prestataire' ? 'prestataire.commandes' : 'client.commandes';
const routeConversation = (id) => route(`${props.role}.messagerie.show`, id);
const routeListe = () => route(`${props.role}.messagerie`);

/* ---------------- Liste des conversations ---------------- */

let delaiRecherche = null;

async function chargerListe() {
    try {
        const { data } = await api.conversations(recherche.value.trim());
        liste.value = data.conversations;
    } catch {
        // Liste conservee : nouvel essai a la prochaine actualisation.
    } finally {
        chargementListe.value = false;
    }
}

watch(recherche, () => {
    window.clearTimeout(delaiRecherche);
    delaiRecherche = window.setTimeout(chargerListe, 300);
});

function heureCourte(iso) {
    if (!iso) return '';
    const date = new Date(iso);
    const aujourdHui = new Date();

    if (date.toDateString() === aujourdHui.toDateString()) {
        return date.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
    }

    const hier = new Date(aujourdHui);
    hier.setDate(hier.getDate() - 1);

    if (date.toDateString() === hier.toDateString()) {
        return t('pages.messagerie.app.yesterday');
    }

    return date.toLocaleDateString(undefined, { day: '2-digit', month: '2-digit' });
}

async function basculerEpingle(item) {
    const valeur = !item.epinglee;
    item.epinglee = valeur;

    try {
        await api.epingler(item.commande_id, valeur);
        chargerListe();
    } catch {
        item.epinglee = !valeur;
        pushToast('error', t('pages.messagerie.app.errors.generic'));
    }
}

/* ---------------- Conversation ouverte ---------------- */

let desabonnerConversation = () => {};
let quitterPresence = () => {};

async function ouvrir(id, { pousserHistorique = true } = {}) {
    if (!id) return;

    desabonnerConversation();
    quitterPresence();
    ouverte.value = id;
    conversation.value = liste.value.find((c) => c.commande_id === id) ?? null;
    messages.value = [];
    appels.value = [];
    nouveauxEnBas.value = 0;
    enLigne.value = false;
    chargementFil.value = true;

    if (pousserHistorique && window.location.href !== routeConversation(id)) {
        window.history.pushState({ messagerie: id }, '', routeConversation(id));
    }

    try {
        const { data } = await api.messages(id);
        conversation.value = data.conversation;
        messages.value = data.messages;
        appels.value = data.appels ?? [];
        plusAnciens.value = data.plus_anciens;
        await defilerEnBas(false);
        marquerLu();
    } catch (erreur) {
        pushToast('error', messageErreur(erreur, t('pages.messagerie.app.errors.load')));
    } finally {
        chargementFil.value = false;
    }

    desabonnerConversation = ecouter(`conversation.${id}`, {
        'message.envoye': ({ message }) => recevoir(message),
        'message.modifie': ({ message }) => remplacer(message),
        'messages.lus': ({ ids, lu_le: luLe, lecteur_id: lecteur }) => {
            if (lecteur === props.moi.id) return;
            messages.value.forEach((m) => {
                if (ids.includes(m.id)) m.lu_le = luLe;
            });
        },
    });

    quitterPresence = presence(`en-ligne.${id}`, {
        surListe: (membres) => { enLigne.value = membres.some((m) => m.id !== props.moi.id); },
        surArrivee: (membre) => { if (membre.id !== props.moi.id) enLigne.value = true; },
        surDepart: (membre) => { if (membre.id !== props.moi.id) enLigne.value = false; },
    });

    nextTick(() => composeur.value?.focus());
}

function fermer() {
    desabonnerConversation();
    quitterPresence();
    ouverte.value = null;
    conversation.value = null;
    window.history.pushState({ messagerie: null }, '', routeListe());
}

function surRetourNavigateur() {
    const correspondance = window.location.pathname.match(/\/commandes\/(\d+)\/messages/);

    if (correspondance) {
        ouvrir(Number(correspondance[1]), { pousserHistorique: false });
    } else {
        desabonnerConversation();
        quitterPresence();
        ouverte.value = null;
    }
}

async function chargerPlusAnciens() {
    if (!plusAnciens.value || chargementHistorique.value || !messages.value.length) return;

    chargementHistorique.value = true;
    const hauteurAvant = fil.value?.scrollHeight ?? 0;

    try {
        const { data } = await api.messages(ouverte.value, messages.value[0].id);
        messages.value = [...data.messages, ...messages.value];
        plusAnciens.value = data.plus_anciens;
        await nextTick();

        if (fil.value) fil.value.scrollTop = fil.value.scrollHeight - hauteurAvant;
    } catch {
        pushToast('error', t('pages.messagerie.app.errors.load'));
    } finally {
        chargementHistorique.value = false;
    }
}

function presDuBas() {
    const el = fil.value;

    return !el || el.scrollHeight - el.scrollTop - el.clientHeight < 160;
}

async function defilerEnBas(doux = true) {
    await nextTick();
    const el = fil.value;

    if (el) el.scrollTo({ top: el.scrollHeight, behavior: doux ? 'smooth' : 'auto' });
    nouveauxEnBas.value = 0;
    collerEnBas = true;
}

/** Vrai tant que l'utilisateur n'a pas remonte le fil lui-meme. */
let collerEnBas = true;

/** Une photo ou une video qui finit de charger ne doit pas faire remonter le fil. */
function surChargementMedia() {
    if (collerEnBas && fil.value) fil.value.scrollTop = fil.value.scrollHeight;
}

function surDefilement() {
    collerEnBas = presDuBas();
    if (fil.value && fil.value.scrollTop < 80) chargerPlusAnciens();
    if (presDuBas()) nouveauxEnBas.value = 0;
}

/** Lecture reelle : seulement si la conversation est affichee et la page visible. */
function marquerLu() {
    if (!ouverte.value || document.visibilityState !== 'visible') return;

    const nonLus = messages.value.some((m) => !m.de_moi && !m.lu_le);

    if (!nonLus) return;

    api.lire(ouverte.value).then(({ data }) => {
        const maintenant = new Date().toISOString();
        messages.value.forEach((m) => {
            if (data.ids.includes(m.id)) m.lu_le = maintenant;
        });
        const item = liste.value.find((c) => c.commande_id === ouverte.value);
        if (item) item.non_lus = 0;
    }).catch(() => {});
}

function recevoir(message) {
    if (messages.value.some((m) => m.id === message.id)) return;

    const enBas = presDuBas();
    messages.value.push({ ...message, de_moi: message.auteur_id === props.moi.id });

    if (enBas) {
        defilerEnBas();
    } else {
        nouveauxEnBas.value += 1;
    }

    marquerLu();
}

function remplacer(message) {
    const index = messages.value.findIndex((m) => m.id === message.id);

    if (index !== -1) {
        messages.value[index] = { ...messages.value[index], ...message, de_moi: message.auteur_id === props.moi.id };
    }
}

/* ---------------- Envoi (optimiste) ---------------- */

async function envoyer(contenu) {
    if (!ouverte.value) return;

    const local = {
        id: `local-${uuid()}`,
        client_uuid: uuid(),
        commande_id: ouverte.value,
        auteur_id: props.moi.id,
        de_moi: true,
        type: contenu.audio ? 'audio' : contenu.video ? 'video' : contenu.images?.length ? 'image' : 'texte',
        contenu: contenu.contenu || null,
        envoye_le: new Date().toISOString(),
        lu_le: null,
        modifie_le: null,
        etat: 'envoi',
        progression: contenu.images?.length || contenu.video || contenu.audio ? 0 : null,
        pieces: [
            ...(contenu.apercus ?? []).map((url) => ({ type: 'image', url })),
            ...(contenu.apercuVideo ? [{ type: 'video', url: contenu.apercuVideo, duree: contenu.duree }] : []),
            ...(contenu.apercuAudio ? [{ type: 'audio', url: contenu.apercuAudio, duree: contenu.duree }] : []),
        ],
        brouillon: contenu,
    };

    messages.value.push(local);
    defilerEnBas();
    await transmettre(local);
}

async function transmettre(local) {
    const brouillon = local.brouillon;
    const donnees = new FormData();
    donnees.append('client_uuid', local.client_uuid);

    if (brouillon.contenu) donnees.append('contenu', brouillon.contenu);
    (brouillon.images ?? []).forEach((f) => donnees.append('images[]', f));
    if (brouillon.video) donnees.append('video', brouillon.video);
    if (brouillon.audio) donnees.append('audio', brouillon.audio);
    if (brouillon.duree) donnees.append('duree', String(brouillon.duree));

    const index = () => messages.value.findIndex((m) => m.client_uuid === local.client_uuid);
    const courant = () => messages.value[index()];

    try {
        const { data } = await api.envoyer(local.commande_id, donnees, (p) => {
            if (courant()) courant().progression = p;
        });

        if (index() !== -1) messages.value[index()] = data.message;
        chargerListe();
    } catch (erreur) {
        if (courant()) {
            courant().etat = 'echec';
            courant().erreur = erreur?.response
                ? messageErreur(erreur, t('pages.messagerie.app.errors.send'))
                : t('pages.messagerie.app.errors.network');
        }
    }
}

function reessayer(message) {
    message.etat = 'envoi';
    message.erreur = null;
    transmettre(message);
}

async function modifier(message, contenu) {
    try {
        const { data } = await api.modifier(message.id, contenu);
        remplacer(data.message);
    } catch (erreur) {
        pushToast('error', messageErreur(erreur, t('pages.messagerie.app.errors.edit')));

        throw erreur;
    }
}

/* ---------------- Fil : dates et appels intercales ---------------- */

const elements = computed(() => {
    const entrees = [
        ...messages.value.map((m) => ({ cle: `m-${m.id}`, date: m.envoye_le, message: m })),
        ...appels.value.map((a) => ({ cle: `a-${a.id}`, date: a.cree_le, appel: a })),
    ].sort((a, b) => new Date(a.date) - new Date(b.date));

    const resultat = [];
    let jour = null;

    for (const entree of entrees) {
        const cle = new Date(entree.date).toDateString();

        if (cle !== jour) {
            jour = cle;
            resultat.push({ cle: `j-${cle}`, separateur: libelleJour(entree.date) });
        }

        resultat.push(entree);
    }

    return resultat;
});

function libelleJour(iso) {
    const date = new Date(iso);
    const aujourdHui = new Date();
    const hier = new Date();
    hier.setDate(hier.getDate() - 1);

    if (date.toDateString() === aujourdHui.toDateString()) return t('pages.messagerie.app.today');
    if (date.toDateString() === hier.toDateString()) return t('pages.messagerie.app.yesterday');

    return date.toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: date.getFullYear() !== aujourdHui.getFullYear() ? 'numeric' : undefined });
}

function libelleAppel(a) {
    if (a.statut === 'termine') return t('pages.messagerie.calls.log.done', { duree: duree(a.duree ?? 0) });
    if (a.statut === 'manque' && !a.sortant) return t('pages.messagerie.calls.log.missed');

    return t(a.sortant ? 'pages.messagerie.calls.log.outgoing_unanswered' : 'pages.messagerie.calls.log.declined');
}

/* ---------------- Activite et notifications navigateur ---------------- */

let desabonnerUtilisateur = () => {};
let actualisation = null;

function demanderNotifications() {
    Notification.requestPermission().then((p) => { permissionNotif.value = p; });
}

function surActivite(evenement) {
    const item = liste.value.find((c) => c.commande_id === evenement.commande_id);

    if (!item) {
        chargerListe();
    } else {
        if (evenement.commande_id !== ouverte.value || document.visibilityState !== 'visible') {
            item.non_lus = evenement.non_lus;
        }

        if (evenement.extrait !== undefined) {
            item.dernier_message = { extrait: evenement.extrait, type: evenement.type, envoye_le: evenement.envoye_le, de_moi: false, lu: false };
        }
    }

    // Notification du navigateur sans le contenu du message (confidentialite).
    if (evenement.extrait !== undefined && document.visibilityState !== 'visible' && permissionNotif.value === 'granted') {
        const notification = new Notification(t('pages.messagerie.app.browser_notification_title'), {
            body: t('pages.messagerie.app.browser_notification_body', { nom: evenement.auteur ?? '' }),
            tag: `kc-conversation-${evenement.commande_id}`,
        });
        notification.onclick = () => {
            window.focus();
            ouvrir(evenement.commande_id);
            notification.close();
        };
    }
}

/** Sans temps reel : liste et fil sont relus toutes les 5 secondes. */
async function actualiserSansTempsReel() {
    if (connecte.value || document.visibilityState !== 'visible') return;

    await chargerListe();

    if (!ouverte.value || chargementFil.value) return;

    try {
        const { data } = await api.messages(ouverte.value);
        data.messages.forEach((m) => {
            const existant = messages.value.find((x) => x.id === m.id);

            if (existant) {
                Object.assign(existant, m);
            } else if (!messages.value.some((x) => x.client_uuid && x.client_uuid === m.client_uuid)) {
                recevoir(m);
            }
        });
    } catch {
        // Nouvel essai au prochain tour.
    }
}

function surVisibilite() {
    if (document.visibilityState === 'visible') marquerLu();
}

onMounted(async () => {
    desabonnerUtilisateur = ecouter(`utilisateur.${props.moi.id}`, { 'conversation.activite': surActivite });
    window.addEventListener('popstate', surRetourNavigateur);
    document.addEventListener('visibilitychange', surVisibilite);
    actualisation = window.setInterval(actualiserSansTempsReel, 5000);

    await chargerListe();

    if (props.commandeOuverte) ouvrir(props.commandeOuverte, { pousserHistorique: false });
});

onBeforeUnmount(() => {
    desabonnerUtilisateur();
    desabonnerConversation();
    quitterPresence();
    window.clearInterval(actualisation);
    window.removeEventListener('popstate', surRetourNavigateur);
    document.removeEventListener('visibilitychange', surVisibilite);
});

const peutAppeler = computed(() => appelsDisponibles() && connecte.value && appel.phase === 'repos');
</script>

<template>
    <Head :title="t('pages.messagerie.index.title')" />

    <AuthenticatedLayout>
        <h1 class="sr-only">{{ t('pages.messagerie.index.title') }}</h1>

        <div class="-mx-4 -mt-6 flex h-[calc(100dvh-4rem-4.5rem)] overflow-hidden border-kc-border bg-kc-surface sm:-mx-6 lg:mx-0 lg:mt-0 lg:h-[calc(100dvh-7rem)] lg:rounded-2xl lg:border">
            <!-- Colonne gauche : conversations -->
            <aside
                class="flex w-full flex-col border-kc-border md:w-80 md:border-r lg:w-96"
                :class="ouverte ? 'hidden md:flex' : 'flex'"
                :aria-label="t('pages.messagerie.index.conversations')"
            >
                <div class="border-b border-kc-border p-3">
                    <div class="flex items-center justify-between gap-2 px-1 pb-3">
                        <p class="font-display text-xl font-medium text-kc-text">{{ t('pages.messagerie.index.title') }}</p>
                        <button
                            v-if="permissionNotif === 'default'"
                            type="button"
                            class="kc-icon-button h-9 text-xs"
                            :title="t('pages.messagerie.app.enable_notifications')"
                            :aria-label="t('pages.messagerie.app.enable_notifications')"
                            @click="demanderNotifications"
                        ><Bell class="h-4 w-4" aria-hidden="true" /></button>
                    </div>
                    <label for="kc-recherche-conversations" class="sr-only">{{ t('pages.messagerie.app.search') }}</label>
                    <div class="relative">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                        <input id="kc-recherche-conversations" v-model="recherche" type="search" class="kc-control min-h-10 rounded-full pl-9" :placeholder="t('pages.messagerie.app.search')" />
                    </div>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto">
                    <div v-if="chargementListe" class="space-y-1 p-3" aria-hidden="true">
                        <div v-for="n in 5" :key="n" class="flex items-center gap-3 p-2">
                            <div class="kc-skeleton h-11 w-11 rounded-full" />
                            <div class="flex-1 space-y-2"><div class="kc-skeleton h-3 w-2/3" /><div class="kc-skeleton h-3 w-1/2" /></div>
                        </div>
                    </div>

                    <ul v-else-if="liste.length" class="divide-y divide-kc-border-soft">
                        <li v-for="item in liste" :key="item.commande_id" class="group relative">
                            <button
                                type="button"
                                class="flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-kc-surface-2"
                                :class="ouverte === item.commande_id ? 'bg-kc-surface-3' : ''"
                                :aria-current="ouverte === item.commande_id ? 'true' : undefined"
                                @click="ouvrir(item.commande_id)"
                            >
                                <img v-if="item.interlocuteur.photo" :src="item.interlocuteur.photo" :alt="item.interlocuteur.nom" class="h-12 w-12 shrink-0 rounded-full object-cover" />
                                <KcAvatar v-else :name="item.interlocuteur.nom" size="md" class="shrink-0" />
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-2">
                                        <span class="truncate font-semibold text-kc-text">{{ item.interlocuteur.nom }}</span>
                                        <span class="tabular shrink-0 text-xs" :class="item.non_lus ? 'font-semibold text-kc-success' : 'text-kc-text-subtle'">{{ heureCourte(item.dernier_message?.envoye_le) }}</span>
                                    </span>
                                    <span class="mt-0.5 block truncate text-xs text-kc-text-subtle">{{ item.service }}</span>
                                    <span class="mt-0.5 flex items-center justify-between gap-2">
                                        <span class="truncate text-sm" :class="item.non_lus ? 'font-medium text-kc-text' : 'text-kc-text-muted'">
                                            {{ item.dernier_message?.de_moi ? `${t('pages.messagerie.app.you')} ` : '' }}{{ item.dernier_message?.extrait }}
                                        </span>
                                        <span class="flex shrink-0 items-center gap-1.5">
                                            <Pin v-if="item.epinglee" class="h-3.5 w-3.5 text-kc-text-faint" :aria-label="t('pages.messagerie.app.pinned')" />
                                            <span v-if="item.non_lus" class="tabular flex h-5 min-w-5 items-center justify-center rounded-full bg-kc-success px-1.5 text-xs font-semibold text-white" :aria-label="t('pages.messagerie.index.unread', { count: item.non_lus })">{{ item.non_lus }}</span>
                                        </span>
                                    </span>
                                </span>
                            </button>
                            <button
                                type="button"
                                class="absolute right-2 top-2 rounded-full p-1.5 text-kc-text-faint opacity-0 transition-opacity hover:bg-kc-surface-3 hover:text-kc-text focus:opacity-100 group-hover:opacity-100"
                                :aria-label="item.epinglee ? t('pages.messagerie.app.unpin') : t('pages.messagerie.app.pin')"
                                @click.stop="basculerEpingle(item)"
                            >
                                <PinOff v-if="item.epinglee" class="h-3.5 w-3.5" aria-hidden="true" />
                                <Pin v-else class="h-3.5 w-3.5" aria-hidden="true" />
                            </button>
                        </li>
                    </ul>

                    <KcEmptyState
                        v-else
                        class="m-4"
                        :title="recherche ? t('pages.messagerie.app.no_results') : t('pages.messagerie.index.empty_title')"
                        :description="recherche ? '' : t('pages.messagerie.index.empty_description')"
                    >
                        <template #icon><MessageCircle class="h-4 w-4" aria-hidden="true" /></template>
                        <template v-if="!recherche" #action>
                            <Link :href="route(commandesRoute)" class="kc-link text-sm font-semibold text-kc-text underline decoration-kc-accent underline-offset-4">{{ t('pages.messagerie.index.see_bookings') }}</Link>
                        </template>
                    </KcEmptyState>
                </div>
            </aside>

            <!-- Zone centrale : conversation -->
            <section class="relative min-w-0 flex-1 flex-col bg-kc-sand" :class="ouverte ? 'flex' : 'hidden md:flex'">
                <template v-if="ouverte">
                    <header class="flex items-center gap-3 border-b border-kc-border bg-kc-surface px-3 py-2.5 sm:px-4">
                        <button type="button" class="kc-icon-button md:hidden" :aria-label="t('pages.messagerie.app.back')" @click="fermer"><ArrowLeft class="h-5 w-5" aria-hidden="true" /></button>
                        <template v-if="conversation">
                            <div class="relative shrink-0">
                                <img v-if="conversation.interlocuteur.photo" :src="conversation.interlocuteur.photo" :alt="conversation.interlocuteur.nom" class="h-10 w-10 rounded-full object-cover" />
                                <KcAvatar v-else :name="conversation.interlocuteur.nom" size="sm" />
                                <span v-if="enLigne" class="absolute bottom-0 right-0 h-3 w-3 rounded-full border-2 border-kc-surface bg-kc-success" aria-hidden="true" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <h2 class="truncate font-semibold text-kc-text">{{ conversation.interlocuteur.nom }}</h2>
                                <p class="truncate text-xs text-kc-text-subtle">
                                    <span v-if="enLigne" class="text-kc-success">{{ t('pages.messagerie.app.online') }} · </span>{{ conversation.service }}
                                </p>
                            </div>
                            <button
                                type="button"
                                class="kc-icon-button"
                                :disabled="!peutAppeler"
                                :title="peutAppeler ? t('pages.messagerie.calls.call') : t('pages.messagerie.calls.unavailable')"
                                :aria-label="t('pages.messagerie.calls.call')"
                                @click="appeler(ouverte, conversation.interlocuteur)"
                            ><Phone class="h-5 w-5" aria-hidden="true" /></button>
                        </template>
                    </header>

                    <div ref="fil" class="min-h-0 flex-1 space-y-1.5 overflow-y-auto py-4" role="log" aria-live="polite" :aria-label="t('pages.messagerie.show.messages_aria')" @scroll.passive="surDefilement" @load.capture="surChargementMedia" @loadedmetadata.capture="surChargementMedia">
                        <p v-if="chargementHistorique" class="py-2 text-center text-xs text-kc-text-subtle">{{ t('pages.messagerie.app.loading_history') }}</p>
                        <div v-if="chargementFil" class="space-y-3 px-6" aria-hidden="true">
                            <div v-for="n in 4" :key="n" class="kc-skeleton h-10" :class="n % 2 ? 'mr-auto w-2/3' : 'ml-auto w-1/2'" />
                        </div>
                        <p v-else-if="!elements.length" class="mx-auto mt-10 max-w-xs rounded-xl bg-kc-surface px-4 py-3 text-center text-sm text-kc-text-muted">{{ t('pages.messagerie.show.empty_messages') }}</p>

                        <template v-for="element in elements" :key="element.cle">
                            <div v-if="element.separateur" class="flex justify-center py-2">
                                <span class="rounded-full bg-kc-surface px-3 py-1 text-xs font-medium text-kc-text-muted shadow-xs first-letter:uppercase">{{ element.separateur }}</span>
                            </div>
                            <div v-else-if="element.appel" class="flex justify-center py-1">
                                <span class="inline-flex items-center gap-2 rounded-full bg-kc-surface px-3 py-1 text-xs text-kc-text-muted shadow-xs" :class="element.appel.statut === 'manque' && !element.appel.sortant ? 'text-kc-danger' : ''">
                                    <Phone class="h-3.5 w-3.5" aria-hidden="true" /> {{ libelleAppel(element.appel) }} · {{ new Date(element.appel.cree_le).toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' }) }}
                                </span>
                            </div>
                            <KcBulleMessage
                                v-else
                                :message="element.message"
                                :sur-modification="modifier"
                                @reessayer="reessayer"
                                @ouvrir-image="(images, index) => (visionneuse = { images, index })"
                            />
                        </template>
                    </div>

                    <button
                        v-if="nouveauxEnBas"
                        type="button"
                        class="absolute bottom-24 right-5 flex items-center gap-1.5 rounded-full bg-kc-surface px-3 py-2 text-sm font-semibold text-kc-text shadow-floating"
                        @click="defilerEnBas()"
                    >
                        <ArrowDown class="h-4 w-4" aria-hidden="true" /> {{ t('pages.messagerie.app.new_messages', { count: nouveauxEnBas }) }}
                    </button>

                    <KcComposeur ref="composeur" :limites="limites" :desactive="chargementFil" @envoyer="envoyer" @erreur="(m) => pushToast('error', m)" />
                </template>

                <div v-else class="flex flex-1 flex-col items-center justify-center p-8 text-center">
                    <span class="flex h-16 w-16 items-center justify-center rounded-full bg-kc-surface text-kc-accent-strong"><MessageCircle class="h-7 w-7" aria-hidden="true" /></span>
                    <p class="mt-4 font-display text-2xl font-medium text-kc-text">{{ t('pages.messagerie.app.choose_title') }}</p>
                    <p class="mt-2 max-w-sm text-sm text-kc-text-muted">{{ t('pages.messagerie.app.choose_text') }}</p>
                    <p v-if="!connecte" class="mt-4 max-w-sm text-xs text-kc-text-subtle">{{ t('pages.messagerie.app.realtime_off') }}</p>
                </div>
            </section>
        </div>

        <KcVisionneuse v-if="visionneuse" :images="visionneuse.images" :index="visionneuse.index" @fermer="visionneuse = null" />
    </AuthenticatedLayout>
</template>
