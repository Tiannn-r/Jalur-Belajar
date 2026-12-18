import defaultTheme from 'tailwindcss/defaultTheme';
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
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Konsumsi token CSS agar warna konsisten di seluruh komponen
                brand: {
                    50: 'rgb(var(--palette-coral-50) / <alpha-value>)',
                    100: 'rgb(var(--palette-coral-100) / <alpha-value>)',
                    200: 'rgb(var(--palette-coral-200) / <alpha-value>)',
                    400: 'rgb(var(--palette-coral-400) / <alpha-value>)',
                    500: 'rgb(var(--palette-coral-600) / <alpha-value>)',
                    600: 'rgb(var(--palette-coral-600) / <alpha-value>)',
                    700: 'rgb(var(--palette-coral-700) / <alpha-value>)',
                },
            },
        },
    },

    plugins: [forms],
};
