import { reactive } from 'vue';

/**
 * File d'attente des notifications ephemeres.
 *
 * L'etat est partage au niveau du module afin que n'importe quelle page puisse
 * pousser un message sans avoir a remonter jusqu'au `KcToaster` de la mise en page.
 *
 * Duree d'affichage : 6 s, 10 s pour une erreur (le temps de la lire). Le
 * compte a rebours s'arrete tant que la souris ou le focus est sur le message.
 */

const DUREES = { error: 10000, warning: 8000 };
const DUREE_PAR_DEFAUT = 6000;
const MAXIMUM = 4;

const state = reactive({
    messages: [],
});

/** id -> { timer, reste, depart } */
const minuteries = new Map();

let sequence = 0;

function demarrer(id, duree) {
    if (typeof window === 'undefined') {
        return;
    }

    minuteries.set(id, {
        reste: duree,
        depart: Date.now(),
        timer: window.setTimeout(() => dismissToast(id), duree),
    });
}

/**
 * Ajoute une notification ephemere (la plus recente en haut).
 *
 * @param {'info'|'success'|'warning'|'error'} variant
 * @param {string} text
 * @returns {number} identifiant de la notification
 */
export function pushToast(variant, text) {
    // Le meme message deja affiche n'est pas empile une seconde fois.
    if (state.messages.some((message) => message.variant === variant && message.text === text)) {
        return 0;
    }

    const id = ++sequence;
    const duree = DUREES[variant] ?? DUREE_PAR_DEFAUT;

    state.messages = [{ id, variant, text, duree }, ...state.messages].slice(0, MAXIMUM);
    demarrer(id, duree);

    return id;
}

/** Suspend la disparition (survol ou focus). */
export function pauseToast(id) {
    const minuterie = minuteries.get(id);

    if (!minuterie || minuterie.timer === null) {
        return;
    }

    window.clearTimeout(minuterie.timer);
    minuterie.reste = Math.max(1500, minuterie.reste - (Date.now() - minuterie.depart));
    minuterie.timer = null;
}

/** Reprend la disparition. */
export function resumeToast(id) {
    const minuterie = minuteries.get(id);

    if (!minuterie || minuterie.timer !== null) {
        return;
    }

    demarrer(id, minuterie.reste);
}

/**
 * Retire une notification ephemere.
 *
 * @param {number} id
 */
export function dismissToast(id) {
    const minuterie = minuteries.get(id);

    if (minuterie?.timer) {
        window.clearTimeout(minuterie.timer);
    }

    minuteries.delete(id);
    state.messages = state.messages.filter((message) => message.id !== id);
}

/**
 * @returns {{ messages: Array<{ id: number, variant: string, text: string, duree: number }> }}
 */
export function toasterState() {
    return state;
}
