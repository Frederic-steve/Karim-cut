import { computed, ref } from 'vue';

/**
 * Traductions de l'interface (FR / EN).
 *
 * Les libelles sont centralises cote serveur dans `lang/{fr,en}/ui.php` et
 * transmis a chaque page via la prop Inertia `translations` (voir
 * `HandleInertiaRequests`). Le front n'embarque aucun libelle en dur : une
 * cle absente est signalee en console et l'on retombe sur la cle elle-meme,
 * afin qu'une chaine manquante soit visible sans casser la page.
 *
 * La langue active est la prop `locale` ; elle est positionnee par le
 * middleware `SetLocale` a partir du choix memorise en session.
 *
 * L'etat est reactif et global : les composants qui appellent `t()` dans
 * leur gabarit se rerendent automatiquement au changement de langue.
 */

/** Locale active (`fr` ou `en`). */
export const locale = ref('fr');

/** Langues disponibles : `{ fr: 'Français', en: 'English' }`. */
export const availableLocales = ref({ fr: 'Français', en: 'English' });

/** Dictionnaire des libelles traduits. */
export const translations = ref({});

/**
 * Met a jour l'etat de traduction depuis les props d'une page Inertia.
 *
 * @param {object} props
 */
export function setI18nState(props = {}) {
    if (props.locale) {
        locale.value = props.locale;
    }

    if (props.locales) {
        availableLocales.value = props.locales;
    }

    if (props.translations) {
        translations.value = props.translations;
    }
}

/**
 * Remplace les marqueurs `:nom` par les valeurs fournies.
 *
 * @param {string} template
 * @param {object} replacements
 * @returns {string}
 */
function interpolate(template, replacements) {
    if (! replacements || typeof replacements !== 'object') {
        return template;
    }

    return template.replace(/:([a-zA-Z0-9_]+)/g, (match, name) => {
        return Object.prototype.hasOwnProperty.call(replacements, name)
            ? String(replacements[name])
            : match;
    });
}

/**
 * Resout une cle de traduction pointee (`nav.dashboard`) et renvoie la
 * valeur brute, sans interpolation.
 *
 * Le dictionnaire est imbrique : la resolution suit les segments de la
 * cle, comme le fait `t()`.
 *
 * @param {string} key
 * @returns {string|null} la valeur brute, ou `null` si la cle est absente
 */
function resolve(key) {
    const segments = String(key).split('.');
    const dictionary = translations.value ?? {};

    let current = dictionary;

    for (const segment of segments) {
        if (current === null || typeof current !== 'object' || !(segment in current)) {
            return null;
        }

        current = current[segment];
    }

    return typeof current === 'string' ? current : null;
}

/**
 * Resout une cle de traduction pointée (`nav.dashboard`).
 *
 * @param {string} key
 * @param {object} replacements
 * @returns {string}
 */
export function t(key, replacements = {}) {
    const raw = resolve(key);

    if (raw === null) {
        if (import.meta.env.DEV) {
            console.warn(`[i18n] Cle de traduction introuvable : « ${key} »`);
        }

        return key;
    }

    return interpolate(raw, replacements);
}

/**
 * La cle existe-t-elle dans le dictionnaire ? (sans avertissement)
 *
 * @param {string} key
 * @returns {boolean}
 */
export function has(key) {
    return resolve(key) !== null;
}

/**
 * Variante plurielle.
 *
 * Le separateur `|` selectionne la forme, comme en PHP : la premiere
 * variante est utilisee pour 1, la seconde pour les autres valeurs.
 * Exemple : `notifications.unread` = `:count non lue|:count non lues`.
 *
 * @param {string} key
 * @param {number} count
 * @param {object} replacements
 * @returns {string}
 */
export function tc(key, count, replacements = {}) {
    const raw = resolve(key);
    const values = { count, ...replacements };

    if (raw === null || ! raw.includes('|')) {
        return t(key, values);
    }

    const variants = raw.split('|');
    const chosen = count === 1 ? variants[0] : variants[1] ?? variants[0];

    return interpolate(chosen, values);
}

/**
 * Locale de formatage des nombres et des dates.
 *
 * Le franc CFA reste la devise : seule la maniere d'ecrire le separateur
 * de milliers et la date change selon la langue.
 *
 * @param {string} current
 * @returns {string}
 */
export function formattingLocale(current = locale.value) {
    return current === 'en' ? 'en-GB' : 'fr-CM';
}

/**
 * Formate un nombre selon la langue active.
 *
 * @param {number|string} value
 * @param {object} options
 * @returns {string}
 */
export function formatNumber(value, options = {}) {
    const numeric = Number(value);

    return new Intl.NumberFormat(formattingLocale(), {
        maximumFractionDigits: 0,
        ...options,
    }).format(Number.isFinite(numeric) ? numeric : 0);
}

/**
 * Formate une date selon la langue active.
 *
 * @param {string|Date} value
 * @param {object} options
 * @returns {string}
 */
export function formatDate(value, options = {}) {
    if (! value) {
        return '';
    }

    const date = value instanceof Date ? value : new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return new Intl.DateTimeFormat(formattingLocale(), {
        dateStyle: 'medium',
        ...options,
    }).format(date);
}

/**
 * Nom d'une langue, pour l'affichage du selecteur.
 *
 * @param {string} code
 * @returns {string}
 */
export function localeName(code) {
    return availableLocales.value[code] ?? code;
}

/**
 * Liste des langues, sous forme de paires `[code, nom]`.
 *
 * @returns {import('vue').ComputedRef<Array<[string, string]>>}
 */
export function useLocaleOptions() {
    return computed(() => Object.entries(availableLocales.value ?? {}));
}
