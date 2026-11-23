import { locale } from '@/utils/i18n';

/**
 * Utilitaires de notation (notes sur 5).
 *
 * Le serveur renvoie les moyennes au format francais (« 4,9 ») via
 * `App\Support\NoteAvis`, mais certaines requetes renvoient encore la note
 * brute (entier). Ces fonctions normalisent les deux cas.
 *
 * L'affichage suit la langue active : virgule decimale en francais, point
 * decimal en anglais.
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
 * Note affichée selon la langue active (« 4,9 » en fr, « 4.9 » en en).
 *
 * @param {number|string|null|undefined} value
 * @returns {string|null}
 */
export function noteAffichee(value) {
    const note = noteNumerique(value);

    if (note === null) {
        return null;
    }

    const formatted = note.toFixed(1);

    return locale.value === 'en' ? formatted : formatted.replace('.', ',');
}
