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
            // Color de marca del negocio (Sprint 7, HU1, decisión D2). Cada tono lee una
            // variable CSS (--marca-600, etc.) que el layout escribe según el color elegido
            // en "Mi negocio". Así el color cambia sin volver a compilar con Vite.
            colors: {
                marca: Object.fromEntries(
                    [50, 100, 200, 300, 400, 500, 600, 700, 800, 900].map((tono) => [
                        tono,
                        `rgb(var(--marca-${tono}) / <alpha-value>)`,
                    ]),
                ),
            },
        },
    },

    plugins: [forms],
};
