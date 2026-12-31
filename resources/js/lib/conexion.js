/*
 * Qué pasa sin internet. Los textos viven acá para que los envíos de Inertia y
 * los pedidos de datos (guardado de ítems, búsqueda) digan lo mismo.
 */
import { router } from '@inertiajs/react';
import { useSyncExternalStore } from 'react';

export const SIN_CONEXION =
    'Sin conexión a internet. Lo que hagas no se va a guardar hasta que vuelva.';
export const SIN_GUARDAR =
    'No se pudo guardar porque no hay internet. Revisá la conexión y tocá Probar de nuevo.';
export const SIN_CERRAR_SESION =
    'No se pudo cerrar la sesión porque no hay internet. Cuando vuelva la conexión, tocá Cerrar sesión de nuevo.';

/** El pedido no llegó o no volvió: no hubo respuesta del servidor. */
export const esSinRed = (error) =>
    !error?.response &&
    ['ERR_NETWORK', 'ECONNABORTED', 'ETIMEDOUT'].includes(error?.code);

// El envío que no salió, fuera de React: cada pantalla monta su propio layout.
let fallido = null;
const oyentes = new Set();

function ponerFallido(nuevo) {
    fallido = nuevo;
    oyentes.forEach((avisar) => avisar());
}

export const descartarFallido = () => ponerFallido(null);

export const useEnvioFallido = () =>
    useSyncExternalStore(
        (avisar) => {
            oyentes.add(avisar);

            return () => oyentes.delete(avisar);
        },
        () => fallido,
    );

export const useConectado = () =>
    useSyncExternalStore(
        (avisar) => {
            window.addEventListener('online', avisar);
            window.addEventListener('offline', avisar);

            return () => {
                window.removeEventListener('online', avisar);
                window.removeEventListener('offline', avisar);
            };
        },
        () => navigator.onLine,
    );

/**
 * Un solo lugar para todos los envíos de Inertia (formularios, links con POST,
 * router.post...): todos pasan por router.visit. Se recuerda el último que
 * escribe, con sus opciones, para poder repetirlo igual.
 */
export function iniciarConexion() {
    const visitar = router.visit.bind(router);
    let ultimo = null;

    router.visit = (href, opciones = {}) => {
        const metodo = opciones.method ?? 'get';

        if (metodo !== 'get') {
            ultimo = {
                metodo,
                url: new URL(String(href), window.location.href).href.split('#')[0],
                repetir: () => router.visit(href, opciones),
            };
        }

        return visitar(href, opciones);
    };

    // Cualquier pedido nuevo deja sin efecto el aviso anterior.
    router.on('before', () => descartarFallido());

    router.on('exception', (event) => {
        const { exception } = event.detail;
        const { method, url } = exception?.config ?? {};

        // Los pedidos de pantalla (GET) los atiende lib/pwa.js.
        if (!esSinRed(exception) || method !== ultimo?.metodo || url !== ultimo?.url) {
            return;
        }

        event.preventDefault();
        ponerFallido({
            cierraSesion: new URL(url).pathname.endsWith('/logout'),
            repetir: ultimo.repetir,
        });
    });
}
