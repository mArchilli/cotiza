/*
 * Arranque de la app instalable: service worker (public/sw.js), qué pasa sin
 * conexión y qué pasa al volver con "atrás".
 */
import { router } from '@inertiajs/react';

export function iniciarPwa() {
    // Safari y otros pueden mostrar la página anterior desde su memoria, aun
    // después de cerrar sesión: se vuelve a pedir al servidor.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) window.location.reload();
    });

    const local = window.location.hostname === 'localhost';
    if (!('serviceWorker' in navigator) || !(import.meta.env.PROD || local)) {
        return;
    }

    navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});

    /*
     * Al pasar de pantalla, Inertia pide datos, no una página: sin conexión no
     * pasaría nada a la vista. Se abre la dirección de verdad y, si sigue sin
     * conexión, el service worker muestra offline.html.
     */
    let ultima = null;
    router.on('before', (event) => {
        ultima = event.detail.visit;
    });
    router.on('exception', (event) => {
        const sinRed = event.detail.exception?.code === 'ERR_NETWORK';

        if (sinRed && ultima?.method === 'get' && navigator.serviceWorker.controller) {
            event.preventDefault();
            window.location.assign(ultima.url.href);
        }
    });
}
