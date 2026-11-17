import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Design System KARIM-CUT.
 *
 * Identite : creme chaud, encre chaude (stone), accents rose et ambre.
 * Typographie : Figtree (interface) + Fraunces (titres display).
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Fraunces', 'Georgia', 'Cambria', 'Times New Roman', 'serif'],
            },

            colors: {
                kc: {
                    cream: '#fbfaf7',
                    ink: '#241d19',
                    rose: '#e11d48',
                    amber: '#f59e0b',
                    sand: '#f1eee8',
                    plum: '#a21caf',
                },
            },

            boxShadow: {
                xs: '0 1px 2px 0 rgb(36 29 25 / 0.05)',
                card: '0 1px 2px 0 rgb(36 29 25 / 0.04), 0 8px 24px -12px rgb(36 29 25 / 0.12)',
                raised: '0 12px 32px -16px rgb(36 29 25 / 0.22)',
                floating: '0 20px 48px -20px rgb(36 29 25 / 0.28)',
                premium: '0 24px 60px -24px rgba(36, 29, 25, 0.28)',
                brand: '0 10px 24px -10px rgb(225 29 72 / 0.35)',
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
                eyebrow: '0.19em',
                label: '0.12em',
            },

            fontSize: {
                '2xs': ['0.6875rem', { lineHeight: '1rem' }],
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

            screens: {
                xs: '420px',
            },
        },
    },

    plugins: [forms],
};
