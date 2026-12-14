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
                // Une seule couleur d'accent (le vert Jésus Sauve) et des gris neutres.
                brand: colors.emerald,
                gray: colors.zinc,
                canvas: '#f4f6f5',
            },
            boxShadow: {
                card: '0 1px 2px 0 rgb(16 24 20 / 0.04), 0 6px 16px -6px rgb(16 24 20 / 0.06)',
                pop: '0 10px 30px -10px rgb(24 24 27 / 0.20)',
            },
        },
    },

    plugins: [forms],
};
