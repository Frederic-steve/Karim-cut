import { reactive } from 'vue';

/**
 * File d'attente des notifications ephemeres (Design System v2).
 *
 * L'etat est partage au niveau du module afin que n'importe quelle page puisse
 * pousser un message sans avoir a remonter jusqu'au `KcToaster` de la mise en page.
 */

const state = reactive({
    messages: [],
});

let sequence = 0;

/**
 * Ajoute une notification ephemere.
 *
 * @param {'info'|'success'|'warning'|'error'} variant
 * @param {string} text
 * @returns {number} identifiant de la notification
 */
export function pushToast(variant, text) {
    const id = ++sequence;

    state.messages = [...state.messages, { id, variant, text }];

    if (typeof window !== 'undefined') {
        window.setTimeout(() => dismissToast(id), 6000);
    }

    return id;
}

/**
 * Retire une notification ephemere.
 *
 * @param {number} id
 */
export function dismissToast(id) {
    state.messages = state.messages.filter((message) => message.id !== id);
}

/**
 * @returns {{ messages: Array<{ id: number, variant: string, text: string }> }}
 */
export function toasterState() {
    return state;
}
