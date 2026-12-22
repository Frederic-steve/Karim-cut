import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Design System KARIM-CUT.
 *
 * Identite : ivoire et encre en clair, obsidienne et champagne en sombre ;
 * l'or est reserve a l'action principale, a l'etat actif et a la signature.
 * Typographie : Inter (interface) + Fraunces (titres display).
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    // Theme sombre pilote par la classe `dark` posee sur <html> (voir resources/js/utils/theme.js).
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['Fraunces', 'Georgia', 'Cambria', 'Times New Roman', 'serif'],
            },

            /**
             * Couleurs de la marque + tokens semantiques du theme.
             *
             * Les tokens semantiques (surface, text, border, accent...) sont des variables CSS
             * declarees dans resources/css/app.css : leur valeur change avec la classe `dark`.
             * Un composant utilise donc `bg-kc-surface` / `text-kc-text` au lieu de `bg-white` /
             * `text-stone-900`, et le mode sombre s'applique sans dupliquer les classes.
             */
            colors: {
                kc: {
                    // Or premium : suit le theme (or clair en mode sombre).
                    gold: 'rgb(var(--kc-accent) / <alpha-value>)',

                    // Fonds.
                    cream: 'rgb(var(--kc-bg) / <alpha-value>)',
                    sand: 'rgb(var(--kc-sand) / <alpha-value>)',
                    surface: 'rgb(var(--kc-surface) / <alpha-value>)',
                    'surface-2': 'rgb(var(--kc-surface-2) / <alpha-value>)',
                    'surface-3': 'rgb(var(--kc-surface-3) / <alpha-value>)',
                    'surface-4': 'rgb(var(--kc-surface-4) / <alpha-value>)',

                    // Bordures.
                    border: 'rgb(var(--kc-border) / <alpha-value>)',
                    'border-soft': 'rgb(var(--kc-border-soft) / <alpha-value>)',
                    'border-strong': 'rgb(var(--kc-border-strong) / <alpha-value>)',

                    // Contour des champs (contraste 3:1 exige par WCAG 1.4.11).
                    field: 'rgb(var(--kc-field) / <alpha-value>)',

                    // Textes.
                    text: 'rgb(var(--kc-text) / <alpha-value>)',
                    'text-strong': 'rgb(var(--kc-text-strong) / <alpha-value>)',
                    'text-body': 'rgb(var(--kc-text-body) / <alpha-value>)',
                    'text-muted': 'rgb(var(--kc-text-muted) / <alpha-value>)',
                    'text-subtle': 'rgb(var(--kc-text-subtle) / <alpha-value>)',
                    'text-faint': 'rgb(var(--kc-text-faint) / <alpha-value>)',

                    // Accent principal (or).
                    accent: 'rgb(var(--kc-accent) / <alpha-value>)',
                    'accent-hover': 'rgb(var(--kc-accent-hover) / <alpha-value>)',
                    'accent-strong': 'rgb(var(--kc-accent-strong) / <alpha-value>)',
                    'accent-soft': 'rgb(var(--kc-accent-soft) / <alpha-value>)',
                    'accent-border': 'rgb(var(--kc-accent-border) / <alpha-value>)',

                    // Texte pose sur un aplat or (bouton principal).
                    'accent-contrast': 'rgb(var(--kc-accent-contrast) / <alpha-value>)',

                    // Succes.
                    success: 'rgb(var(--kc-success) / <alpha-value>)',
                    'success-strong': 'rgb(var(--kc-success-strong) / <alpha-value>)',
                    'success-soft': 'rgb(var(--kc-success-soft) / <alpha-value>)',
                    'success-border': 'rgb(var(--kc-success-border) / <alpha-value>)',

                    // Alerte.
                    warning: 'rgb(var(--kc-warning) / <alpha-value>)',
                    'warning-strong': 'rgb(var(--kc-warning-strong) / <alpha-value>)',
                    'warning-soft': 'rgb(var(--kc-warning-soft) / <alpha-value>)',
                    'warning-border': 'rgb(var(--kc-warning-border) / <alpha-value>)',

                    // Erreur (destructive) : distincte de l'accent premium.
                    danger: 'rgb(var(--kc-danger) / <alpha-value>)',
                    'danger-strong': 'rgb(var(--kc-danger-strong) / <alpha-value>)',
                    'danger-soft': 'rgb(var(--kc-danger-soft) / <alpha-value>)',
                    'danger-border': 'rgb(var(--kc-danger-border) / <alpha-value>)',

                    'danger-solid': 'rgb(var(--kc-danger-solid) / <alpha-value>)',
                    'danger-solid-hover': 'rgb(var(--kc-danger-solid-hover) / <alpha-value>)',

                    // Information neutre.
                    info: 'rgb(var(--kc-info) / <alpha-value>)',
                    'info-strong': 'rgb(var(--kc-info-strong) / <alpha-value>)',
                    'info-soft': 'rgb(var(--kc-info-soft) / <alpha-value>)',
                    'info-border': 'rgb(var(--kc-info-border) / <alpha-value>)',

                    // Surfaces inversees (boutons « fonce », pastilles pleines).
                    inverse: 'rgb(var(--kc-inverse) / <alpha-value>)',
                    'inverse-text': 'rgb(var(--kc-inverse-text) / <alpha-value>)',
                    'inverse-hover': 'rgb(var(--kc-inverse-hover) / <alpha-value>)',

                    // Anneau de focus (contour des champs en cours de saisie).
                    focus: 'rgb(var(--kc-focus) / <alpha-value>)',
                },
            },

            // L'elevation vient d'abord de la bordure : l'ombre reste reservee aux
            // elements qui flottent vraiment (menus, modales, barres collantes).
            boxShadow: {
                xs: '0 1px 2px 0 rgb(12 13 16 / 0.04)',
                card: '0 1px 2px 0 rgb(12 13 16 / 0.04)',
                raised: '0 4px 16px -6px rgb(12 13 16 / 0.12)',
                floating: '0 16px 40px -12px rgb(12 13 16 / 0.22)',
                premium: '0 24px 64px -20px rgb(12 13 16 / 0.35)',
            },

            borderRadius: {
                '4xl': '2rem',
            },

            transitionDuration: {
                fast: '120ms',
                base: '180ms',
                slow: '280ms',
            },

            transitionTimingFunction: {
                brand: 'cubic-bezier(0.22, 1, 0.36, 1)',
                out: 'cubic-bezier(0.16, 1, 0.3, 1)',
            },

            letterSpacing: {
                eyebrow: '0',
                label: '0',
            },

            fontSize: {
                '2xs': ['0.75rem', { lineHeight: '1rem' }],
            },

            zIndex: {
                nav: '30',
                dropdown: '50',
                modal: '60',
                toast: '70',
            },

            keyframes: {
                'fade-in': {
                    '0%': { opacity: '0' },
                    '100%': { opacity: '1' },
                },
                'fade-up': {
                    '0%': { opacity: '0', transform: 'translateY(12px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'fade-in-down': {
                    '0%': { opacity: '0', transform: 'translateY(-10px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'scale-in': {
                    '0%': { opacity: '0', transform: 'scale(0.96)' },
                    '100%': { opacity: '1', transform: 'scale(1)' },
                },
                'slide-in-left': {
                    '0%': { transform: 'translateX(-100%)' },
                    '100%': { transform: 'translateX(0)' },
                },
                shimmer: {
                    '100%': { transform: 'translateX(100%)' },
                },
            },

            animation: {
                'fade-in': 'fade-in var(--speed, 200ms) cubic-bezier(0.16, 1, 0.3, 1)',
                'fade-up': 'fade-up var(--speed, 280ms) cubic-bezier(0.22, 1, 0.36, 1)',
                'fade-in-down': 'fade-in-down var(--speed, 220ms) cubic-bezier(0.22, 1, 0.36, 1)',
                'scale-in': 'scale-in var(--speed, 180ms) cubic-bezier(0.16, 1, 0.3, 1)',
                'slide-in-left': 'slide-in-left var(--speed, 280ms) cubic-bezier(0.22, 1, 0.36, 1)',
            },

        },
    },

    plugins: [forms],
};
