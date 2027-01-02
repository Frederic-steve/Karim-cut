import { ref } from 'vue';

/**
 * Acces au temps reel (Laravel Reverb via Echo), partage par la messagerie
 * et les appels. Sans Reverb, `connecte` reste faux et les ecrans se
 * rabattent sur une actualisation periodique.
 */
export const connecte = ref(false);

let surveille = false;

function surveiller() {
    if (surveille || typeof window === 'undefined' || !window.Echo) {
        return;
    }

    surveille = true;
    const connexion = window.Echo.connector?.pusher?.connection;

    if (!connexion) {
        return;
    }

    connecte.value = connexion.state === 'connected';
    connexion.bind('state_change', ({ current }) => {
        connecte.value = current === 'connected';
    });
}

export function disponible() {
    surveiller();

    return typeof window !== 'undefined' && Boolean(window.Echo);
}

/** Identifiant de socket : le serveur ne renvoie pas un evenement a son auteur. */
export function socketId() {
    return disponible() ? window.Echo.socketId() : null;
}

/**
 * S'abonne a un canal prive ; renvoie une fonction de desabonnement.
 *
 * @param {string} canal ex. `conversation.12`
 * @param {Record<string, Function>} evenements nom (sans point initial) -> rappel
 */
export function ecouter(canal, evenements) {
    if (!disponible()) {
        return () => {};
    }

    const abonnement = window.Echo.private(canal);

    for (const [nom, rappel] of Object.entries(evenements)) {
        abonnement.listen(`.${nom}`, rappel);
    }

    return () => {
        for (const nom of Object.keys(evenements)) {
            abonnement.stopListening(`.${nom}`);
        }
    };
}

/** Canal de presence : qui est present dans la conversation. */
export function presence(canal, { surListe, surArrivee, surDepart }) {
    if (!disponible()) {
        return () => {};
    }

    window.Echo.join(canal).here(surListe).joining(surArrivee).leaving(surDepart);

    return () => window.Echo.leave(canal);
}

export function quitter(canal) {
    if (disponible()) {
        window.Echo.leave(canal);
    }
}
