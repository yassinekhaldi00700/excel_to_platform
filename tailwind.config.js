import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './config/fichier_global.php',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // UEMF blue (#005696 = brand-700)
                brand: {
                    50: '#e6f0f8', 100: '#cce1f0', 200: '#99c3e1', 300: '#66a5d2', 400: '#3387c3',
                    500: '#0a6cb0', 600: '#0061a6', 700: '#005696', 800: '#00477c', 900: '#003862', 950: '#002642',
                },
                // UEMF green (#63C95B = uemf-green-500)
                'uemf-green': {
                    50: '#eef9ed', 100: '#d9f2d6', 200: '#b5e6b1', 300: '#91da8b', 400: '#7ad173',
                    500: '#63C95B', DEFAULT: '#63C95B', 600: '#4caf45', 700: '#3c8c37', 800: '#2f6d2b',
                },
            },
        },
    },

    plugins: [forms],
};
