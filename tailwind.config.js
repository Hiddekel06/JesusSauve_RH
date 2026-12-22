import defaultTheme from 'tailwindcss/defaultTheme';
import colors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Une seule couleur d'accent : un vert forêt profond, et des gris neutres.
                brand: {
                    50: '#f1f6f3',
                    100: '#dcebe2',
                    200: '#b9d6c5',
                    300: '#8cb9a0',
                    400: '#5c9577',
                    500: '#3b7759',
                    600: '#2a6047',
                    700: '#214d3a',
                    800: '#1a3d2e',
                    900: '#132e23',
                    950: '#0b1d16',
                },
                gray: colors.zinc,
                canvas: '#f4f5f4',
            },
            boxShadow: {
                card: '0 1px 2px 0 rgb(16 24 20 / 0.04), 0 6px 16px -6px rgb(16 24 20 / 0.06)',
                pop: '0 10px 30px -10px rgb(24 24 27 / 0.20)',
            },
        },
    },

    plugins: [forms],
};
