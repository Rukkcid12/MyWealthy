import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

const brand = {
    50: '#ecfdf6', 100: '#d6f7ee', 200: '#a8ecd9', 300: '#72dcc2',
    400: '#2bc7a6', 500: '#0a987e', 600: '#087f6d', 700: '#066958',
    800: '#085448', 900: '#103c35', 950: '#082720',
};

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Plus Jakarta Sans Variable', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand,
                teal: brand,
            },
        },
    },

    plugins: [forms],
};
