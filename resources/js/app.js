import './bootstrap';

// Alpine.js NO se importa acá: Livewire 3 ya incluye Alpine y lo inicia solo.
// Si lo importáramos también, habría dos instancias de Alpine compitiendo en la página.

// PWA: registramos el service worker (public/sw.js) para que la app se pueda instalar.
// Los navegadores solo lo permiten en HTTPS o en localhost.
if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch((error) => {
            console.warn('No se pudo registrar el service worker:', error);
        });
    });
}
