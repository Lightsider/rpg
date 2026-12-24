import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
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
                display: ['Cinzel', 'Georgia', 'serif'],
                chronicle: ['"Crimson Pro"', 'Georgia', 'serif'],
                ui: ['Inter', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                rpg: {
                    oak: 'var(--bg-oak)',
                    umber: 'var(--bg-umber)',
                    card: 'var(--bg-card)',
                    inset: 'var(--bg-inset)',
                    wood: 'var(--border-wood)',
                    gold: 'var(--gold)',
                    'gold-dim': 'var(--gold-dim)',
                    'wax-red': 'var(--wax-red)',
                    'wax-red-bright': 'var(--wax-red-bright)',
                    cobalt: 'var(--cobalt)',
                    'cobalt-bright': 'var(--cobalt-bright)',
                    emerald: 'var(--emerald)',
                    parchment: 'var(--parchment)',
                    'parchment-dark': 'var(--parchment-dark)',
                    ink: 'var(--ink)',
                    text: 'var(--text-warm)',
                    muted: 'var(--text-muted)',
                    dim: 'var(--text-dim)',
                },
            },
        },
    },

    plugins: [forms],
};
