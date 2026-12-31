/*
 * Service worker de Cotizá. Guarda SOLO archivos estáticos sin datos de nadie:
 * el celular puede ser compartido.
 *
 * Nunca guarda páginas, respuestas de Inertia, JSON, PDF, Excel ni nada de las
 * rutas de la app: todo eso va siempre a la red.
 */

// La escribe scripts/pwa.js en cada `npm run build`: no editar a mano.
const VERSION = '7d235b1012ad';
const CACHE = `cotiza-${VERSION}`;

// Se guardan al instalar.
const PRECARGA = [
    '/offline.html',
    '/manifest.webmanifest',
    '/iconos/icono-192.png',
    '/iconos/icono-512.png',
    '/iconos/icono-maskable-512.png',
    '/iconos/apple-touch-icon.png',
    '/iconos/favicon.png',
];

// Los archivos que compila Vite llevan un hash en el nombre: nunca cambian.
const ARCHIVO_COMPILADO = /^\/build\/assets\/[^/]+-[A-Za-z0-9_-]{8}\.[a-z0-9]+$/;
const FUENTES = 'https://fonts.bunny.net';

/** La única puerta a la caché: lo que no esté acá no se guarda. */
function sePuedeGuardar(url) {
    if (url.origin === FUENTES) return true;

    return (
        url.origin === self.location.origin &&
        (PRECARGA.includes(url.pathname) || ARCHIVO_COMPILADO.test(url.pathname))
    );
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE)
            // 'reload': de la red, no de la memoria del navegador.
            .then((cache) => cache.addAll(PRECARGA.map((ruta) => new Request(ruta, { cache: 'reload' }))))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((nombres) => Promise.all(nombres.filter((nombre) => nombre !== CACHE).map((nombre) => caches.delete(nombre))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Guardar, borrar, iniciar sesión…: ni se tocan.
    if (request.method !== 'GET') return;

    // Abrir o recargar una página: siempre la red. Sin conexión, el aviso.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match('/offline.html')));
        return;
    }

    // Los datos de la app (Inertia y JSON) siguen de largo, como sin service worker.
    if (request.headers.has('X-Inertia') || !sePuedeGuardar(new URL(request.url))) return;

    event.respondWith(deLaCache(request));
});

/** Primero la caché; si no está, la red (y se guarda). */
async function deLaCache(request) {
    const cache = await caches.open(CACHE);
    // Sin mirar "Vary": el mismo archivo sirve para cualquier pedido.
    const guardado = await cache.match(request, { ignoreVary: true });
    if (guardado) return guardado;

    const respuesta = await fetch(request);
    if (respuesta.ok) await cache.put(request, respuesta.clone());

    return respuesta;
}
