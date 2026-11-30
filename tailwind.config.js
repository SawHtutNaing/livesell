import defaultTheme from 'tailwindcss/defaultTheme';
import colors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';

const primary = {
    ...colors.green,
    500: '#22C55E',
    600: '#16A34A',
    700: '#15803D',
};

export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                primary,
                indigo: { ...colors.blue, 500: '#3B82F6', 600: '#3B82F6', 700: '#2563EB', 800: '#1D4ED8' },
                secondary: colors.blue,
                tertiary: { ...colors.orange, 400: '#FB923C' },
            },
            fontFamily: {
                sans: ['Inter', 'Brackets', 'Padauk', 'Pyidaungsu', 'Myanmar3', 'Myanmar Text', ...defaultTheme.fontFamily.sans],
                display: ['Manrope', 'Brackets', 'Padauk', 'Pyidaungsu', 'Myanmar Text', ...defaultTheme.fontFamily.sans],
                mono: ['Roboto Mono', 'Padauk', ...defaultTheme.fontFamily.mono],
            },
            borderRadius: {
                DEFAULT: '4px',
                md: '8px',
                lg: '8px',
                xl: '12px',
                '2xl': '20px',
            },
            boxShadow: {
                sm: '0 1px 2px rgb(0 0 0 / 4%), 0 1px 3px rgb(0 0 0 / 6%)',
                DEFAULT: '0 1px 2px rgb(0 0 0 / 4%), 0 1px 3px rgb(0 0 0 / 6%)',
                md: '0 4px 8px rgb(0 0 0 / 6%), 0 2px 4px rgb(0 0 0 / 4%)',
                lg: '0 8px 20px rgb(0 0 0 / 8%), 0 4px 8px rgb(0 0 0 / 4%)',
                xl: '0 16px 40px rgb(0 0 0 / 12%)',
                inner: 'inset 0 1px 2px rgb(0 0 0 / 4%)',
            },
        },
    },
    plugins: [forms],
};
