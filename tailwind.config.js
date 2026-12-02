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
                sans: ['Plus Jakarta Sans', 'Inter', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                logistix: {
                    navy: '#142B4A',
                    'navy-dark': '#0F213A',
                    'navy-light': '#1D3B63',
                    blue: '#2563EB',
                    'blue-hover': '#1D4ED8',
                    accent: '#38BDF8',
                    bg: '#F5F7FB',
                    surface: '#FFFFFF',
                    text: '#172033',
                    muted: '#64748B',
                    border: '#E2E8F0',
                    success: '#16A34A',
                    warning: '#F59E0B',
                    danger: '#DC2626',
                },
            },
            boxShadow: {
                card: '0 1px 3px 0 rgba(20, 43, 74, 0.06), 0 1px 2px -1px rgba(20, 43, 74, 0.04)',
                'card-hover': '0 10px 25px -5px rgba(20, 43, 74, 0.08), 0 4px 10px -6px rgba(20, 43, 74, 0.04)',
            },
        },
    },

    plugins: [forms],
};
