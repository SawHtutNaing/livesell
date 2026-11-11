import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/*
 * Material UI look: the app's accent colour ("indigo" in the views) is Material Blue,
 * the same primary colour MUI uses (#1976d2 = indigo-600 here).
 */
const materialBlue = {
    50: '#e3f2fd',
    100: '#bbdefb',
    200: '#90caf9',
    300: '#64b5f6',
    400: '#42a5f5',
    500: '#1e88e5',
    600: '#1976d2',
    700: '#1565c0',
    800: '#0d47a1',
    900: '#0a3a82',
    950: '#072a5e',
};

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                indigo: materialBlue,
                blue: materialBlue,
            },
            fontFamily: {
                sans: ['Roboto', 'Pyidaungsu', 'Padauk', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
