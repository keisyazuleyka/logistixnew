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
                    navy: '#1E293B',
                    'navy-dark': '#0F172A',
                    'navy-light': '#334155',
                    blue: '#EA580C',
                    'blue-hover': '#C2410C',
                    orange: '#F97316',
                    'orange-dark': '#EA580C',
                    'orange-soft': '#FFF7ED',
                    accent: '#FB923C',
                    bg: '#FFFBF7',
                    surface: '#FFFFFF',
                    text: '#1E293B',
                    muted: '#64748B',
                    border: '#E2E8F0',
                    success: '#16A34A',
                    warning: '#F59E0B',
                    danger: '#DC2626',
                },
            },
            boxShadow: {
                card: '0 1px 3px 0 rgba(234, 88, 12, 0.06), 0 1px 2px -1px rgba(15, 23, 42, 0.04)',
                'card-hover': '0 10px 25px -5px rgba(234, 88, 12, 0.10), 0 4px 10px -6px rgba(15, 23, 42, 0.04)',
            },
        },
    },

    plugins: [forms],
};
