/*
 * Service worker del Turnero (hecho a mano, sin librerías).
 *
 * Objetivo mínimo: que la app sea instalable y que, si no hay conexión,
 * se muestre una página amigable en lugar del error del navegador.
 *
 * A propósito NO guardamos en caché las páginas de la app: los turnos y los
 * datos de la cuenta tienen que verse siempre actualizados.
 */
const VERSION = 'turnero-v1';
const PAGINA_OFFLINE = '/offline.html';

// Al instalar: guardamos solo la página "sin conexión" y el ícono que usa.
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(VERSION)
            .then((cache) => cache.addAll([PAGINA_OFFLINE, '/icons/icon-192.png']))
            .then(() => self.skipWaiting())
    );
});

// Al activar: borramos cachés de versiones anteriores.
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((claves) => Promise.all(
                claves.filter((clave) => clave !== VERSION).map((clave) => caches.delete(clave))
            ))
            .then(() => self.clients.claim())
    );
});

// Navegación: siempre a la red. Si falla (sin conexión), mostramos la página offline.
self.addEventListener('fetch', (event) => {
    if (event.request.mode !== 'navigate') {
        return; // CSS, JS, imágenes y pedidos de Livewire van directo a la red
    }

    event.respondWith(
        fetch(event.request).catch(() => caches.match(PAGINA_OFFLINE))
    );
});
