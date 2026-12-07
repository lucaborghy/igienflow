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

    // Il tema scuro automatico di Breeze è disattivato: l'app usa un solo tema chiaro.
    darkMode: 'class',

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['"Space Grotesk"', 'Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Colore d'accento: cambiarlo qui cambia pulsanti, stati attivi e icone.
                accent: colors.emerald,
                // Blu notte della barra laterale e del testo principale.
                night: {
                    DEFAULT: '#0B1324',
                    800: '#1E293B',
                    700: '#334155',
                },
                // Sfondo dell'area di lavoro.
                canvas: '#F3F5F9',
            },
        },
    },

    plugins: [forms],
};
