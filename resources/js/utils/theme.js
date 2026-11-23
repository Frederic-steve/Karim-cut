import { ref } from 'vue';

/**
 * Theme clair / sombre de KARIM-CUT.
 *
 * Le theme est applique par la classe `dark` sur <html> (Tailwind `darkMode: 'class'`).
 * Il est persiste dans le localStorage du navigateur, avec le systeme comme
 * valeur par defaut quand l'utilisateur n'a jamais fait de choix.
 *
 * Le script inline de resources/views/app.blade.php pose deja la classe avant
 * le premier rendu (aucun clignotement au chargement) ; ce module se contente
 * de refleter l'etat courant et de le changer a la demande.
 */

export const THEME_LIGHT = 'light';
export const THEME_DARK = 'dark';
export const THEME_STORAGE_KEY = 'kc-theme';

/** Etat reactif partage par toute l'application (une seule source de verite). */
export const theme = ref(THEME_LIGHT);

/** Le navigateur prefere-t-il le theme sombre ? */
export function prefersDarkScheme() {
    if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
        return false;
    }

    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

/** Theme memorise par l'utilisateur, ou null. */
export function readStoredTheme() {
    if (typeof window === 'undefined') {
        return null;
    }

    try {
        const stored = window.localStorage.getItem(THEME_STORAGE_KEY);

        return stored === THEME_DARK || stored === THEME_LIGHT ? stored : null;
    } catch (error) {
        // Stockage indisponible (navigation privee) : on garde la preference systeme.
        return null;
    }
}

/** Theme effectif : choix memorise, sinon preference systeme. */
export function resolveTheme() {
    return readStoredTheme() ?? (prefersDarkScheme() ? THEME_DARK : THEME_LIGHT);
}

/**
 * Applique un theme a la page.
 *
 * @param {string} value THEME_LIGHT ou THEME_DARK
 * @param {boolean} persist true pour memoriser le choix de l'utilisateur
 */
export function applyTheme(value, persist = false) {
    const next = value === THEME_DARK ? THEME_DARK : THEME_LIGHT;

    theme.value = next;

    if (typeof document !== 'undefined') {
        const root = document.documentElement;

        root.classList.toggle('dark', next === THEME_DARK);
        root.style.colorScheme = next;
    }

    if (persist && typeof window !== 'undefined') {
        try {
            window.localStorage.setItem(THEME_STORAGE_KEY, next);
        } catch (error) {
            // Le theme reste actif pour la session courante, il ne sera pas memorise.
        }
    }
}

/** Bascule clair / sombre et memorise le choix. */
export function toggleTheme() {
    applyTheme(theme.value === THEME_DARK ? THEME_LIGHT : THEME_DARK, true);
}

/**
 * Synchronise l'etat reactif avec la classe deja posee sur <html> par le
 * script inline du layout. Sans effet de bord au premier chargement.
 */
export function initTheme() {
    if (typeof document === 'undefined') {
        return theme.value;
    }

    const current = document.documentElement.classList.contains('dark') ? THEME_DARK : THEME_LIGHT;

    theme.value = current;

    return current;
}
