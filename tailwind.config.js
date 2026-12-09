import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            colors: {
                // Deep pitch green: primary brand colour.
                pitch: {
                    50: '#f1f8f4',
                    100: '#dcefe3',
                    200: '#badec9',
                    300: '#8ac5a8',
                    400: '#57a482',
                    500: '#358a66',
                    600: '#246e51',
                    700: '#1d5741',
                    800: '#194636',
                    900: '#153a2d',
                    950: '#0a2018',
                },
                // Floodlight lime: accent for highlights and primary CTAs.
                turf: {
                    50: '#f7fee7',
                    100: '#ecfccb',
                    200: '#d9f99d',
                    300: '#bef264',
                    400: '#a3e635',
                    500: '#84cc16',
                    600: '#65a30d',
                },
                mist: '#f4f7f3',
            },
            fontFamily: {
                // Figtree carries the Latin glyphs, Cairo takes over for Arabic.
                sans: ['Figtree', 'Cairo', ...defaultTheme.fontFamily.sans],
                display: ['Figtree', 'Cairo', ...defaultTheme.fontFamily.sans],
            },
            boxShadow: {
                card: '0 1px 2px rgba(12, 41, 32, 0.05), 0 10px 30px -18px rgba(12, 41, 32, 0.35)',
                lift: '0 18px 40px -20px rgba(12, 41, 32, 0.45)',
                inset: 'inset 0 1px 0 rgba(255, 255, 255, 0.08)',
            },
            borderRadius: {
                '4xl': '2rem',
            },
            maxWidth: {
                content: '76rem',
            },
        },
    },

    plugins: [forms],
};
