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
            // Tipografía del sistema operativo: no depende de un CDN externo
            // (más rápido en celulares y funciona sin conexión).
            fontFamily: {
                sans: defaultTheme.fontFamily.sans,
            },
        },
    },

    plugins: [forms],
};
