import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import colors from 'tailwindcss/colors';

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
                brand: colors.green,
                indigo: colors.blue,
                canvas: '#F9FAFB',
                promotion: '#FB923C',
            },
            fontFamily: {
                sans: ['Inter', 'Padauk', 'Pyidaungsu', ...defaultTheme.fontFamily.sans],
                display: ['Manrope', 'Padauk', 'Pyidaungsu', ...defaultTheme.fontFamily.sans],
                mono: ['Roboto Mono', ...defaultTheme.fontFamily.mono],
            },
            borderRadius: { lg: '8px', xl: '12px', '2xl': '20px' },
            boxShadow: {
                sm: '0 1px 2px rgb(0 0 0 / 0.04), 0 1px 3px rgb(0 0 0 / 0.06)',
                md: '0 4px 8px rgb(0 0 0 / 0.06), 0 2px 4px rgb(0 0 0 / 0.04)',
                lg: '0 8px 20px rgb(0 0 0 / 0.08), 0 4px 8px rgb(0 0 0 / 0.04)',
                xl: '0 16px 40px rgb(0 0 0 / 0.12)',
            },
        },
    },
    plugins: [forms],
};
