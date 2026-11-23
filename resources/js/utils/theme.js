import { ref } from 'vue';

/**
 * Theme clair / sombre / systeme de KARIM-CUT.
 *
 * Trois valeurs sont possibles pour la preference de l'utilisateur :
 *   - `light`  : theme clair impose ;
 *   - `dark`   : theme sombre impose ;
 *   - `system` : la preference du systeme d'exploitation est suivie.
 *
 * Le theme est applique par la classe `dark` sur <html> (Tailwind
 * `darkMode: 'class'`). Il est persiste dans le localStorage du navigateur,
 * avec `system` comme valeur par defaut.
 *
 * Le script inline de resources/views/app.blade.php pose deja la classe avant
 * le premier rendu (aucun clignotement au chargement) ; ce module se contente
 * de refleter l'etat courant et de le changer a la demande.
 */

export const THEME_LIGHT = 'light';
export const THEME_DARK = 'dark';
export const THEME_SYSTEM = 'system';
export const THEME_STORAGE_KEY = 'kc-theme';

/** Les trois valeurs acceptees par la preference. */
export const THEME_PREFERENCES = [THEME_LIGHT, THEME_DARK, THEME_SYSTEM];

/** Preference choisie par l'utilisateur (`light`, `dark` ou `system`). */
export const themePreference = ref(THEME_SYSTEM);

/** Theme reellement applique a la page (`light` ou `dark`). */
export const theme = ref(THEME_LIGHT);

/** Le navigateur prefere-t-il le theme sombre ? */
export function prefersDarkScheme() {
    if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
        return false;
    }

    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

/** Preference memorisee par l'utilisateur, ou null. */
export function readStoredPreference() {
    if (typeof window === 'undefined') {
        return null;
    }

    try {
        const stored = window.localStorage.getItem(THEME_STORAGE_KEY);

        return THEME_PREFERENCES.includes(stored) ? stored : null;
    } catch (error) {
        // Stockage indisponible (navigation privee) : on garde la preference systeme.
        return null;
    }
}

/** Theme effectif pour une preference donnee. */
export function resolveTheme(preference) {
    if (preference === THEME_DARK) {
        return THEME_DARK;
    }

    if (preference === THEME_LIGHT) {
        return THEME_LIGHT;
    }

    return prefersDarkScheme() ? THEME_DARK : THEME_LIGHT;
}

/**
 * Applique une preference de theme a la page.
 *
 * @param {string} preference THEME_LIGHT, THEME_DARK ou THEME_SYSTEM
 * @param {boolean} persist true pour memoriser le choix de l'utilisateur
 */
export function applyTheme(preference, persist = false) {
    const next = THEME_PREFERENCES.includes(preference) ? preference : THEME_SYSTEM;

    themePreference.value = next;

    const effective = resolveTheme(next);

    theme.value = effective;

    if (typeof document !== 'undefined') {
        const root = document.documentElement;

        root.classList.toggle('dark', effective === THEME_DARK);
        root.style.colorScheme = effective;
    }

    if (persist && typeof window !== 'undefined') {
        try {
            window.localStorage.setItem(THEME_STORAGE_KEY, next);
        } catch (error) {
            // Le theme reste actif pour la session courante, il ne sera pas memorise.
        }
    }

    return effective;
}

/** Memorise une preference de theme. */
export function setThemePreference(preference) {
    return applyTheme(preference, true);
}

/** Fait défiler les trois valeurs : clair → sombre → système → clair. */
export function toggleTheme() {
    const order = [THEME_LIGHT, THEME_DARK, THEME_SYSTEM];
    const current = order.indexOf(themePreference.value);
    const next = order[(current + 1) % order.length];

    return setThemePreference(next);
}

let systemWatcherAttached = false;

/**
 * Suit les changements de preference du systeme d'exploitation.
 * N'a d'effet que si la preference de l'utilisateur est `system`.
 */
function watchSystemTheme() {
    if (systemWatcherAttached || typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
        return;
    }

    const media = window.matchMedia('(prefers-color-scheme: dark)');

    media.addEventListener('change', () => {
        if (themePreference.value === THEME_SYSTEM) {
            applyTheme(THEME_SYSTEM, false);
        }
    });

    systemWatcherAttached = true;
}

/**
 * Synchronise l'etat reactif avec la classe deja posee sur <html> par le
 * script inline du layout. Sans effet de bord au premier chargement.
 */
export function initTheme() {
    const preference = readStoredPreference() ?? THEME_SYSTEM;

    themePreference.value = preference;

    const effective = resolveTheme(preference);

    theme.value = effective;

    // La classe est deja posee par le script inline ; on ne fait que la
    // confirmer, et on suit le systeme si la preference l'impose.
    if (typeof document !== 'undefined') {
        const root = document.documentElement;

        root.classList.toggle('dark', effective === THEME_DARK);
        root.style.colorScheme = effective;
    }

    watchSystemTheme();

    return effective;
}
