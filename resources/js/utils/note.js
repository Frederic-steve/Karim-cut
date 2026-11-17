/**
 * Utilitaires de notation (notes sur 5).
 *
 * Le serveur renvoie les moyennes au format français (« 4,9 ») via
 * `App\Support\NoteAvis`, mais certaines requêtes renvoient encore la note
 * brute (entier). Ces fonctions normalisent les deux cas.
 */

/**
 * Convertit une note en nombre, ou `null` si la note est absente.
 *
 * @param {number|string|null|undefined} value
 * @returns {number|null}
 */
export function noteNumerique(value) {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    const parsed = Number(String(value).replace(',', '.'));

    return Number.isFinite(parsed) ? parsed : null;
}

/**
 * Note affichée à la française (« 4,9 »), ou `null` si la note est absente.
 *
 * @param {number|string|null|undefined} value
 * @returns {string|null}
 */
export function noteAffichee(value) {
    const note = noteNumerique(value);

    if (note === null) {
        return null;
    }

    return note.toFixed(1).replace('.', ',');
}
