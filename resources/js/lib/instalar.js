/*
 * Instalar Cotizá como app.
 *
 * Chrome, Edge y Samsung Internet avisan con "beforeinstallprompt", que llega
 * una sola vez y puede llegar antes de que React dibuje: por eso se escucha acá,
 * al cargar el módulo. Safari (iPhone y iPad) no lo tiene: se explican los pasos.
 */
import { useState, useSyncExternalStore } from 'react';

const CLAVE = 'cotiza-instalar-despues';
const TREINTA_DIAS = 30 * 24 * 60 * 60 * 1000;

const esStandalone = () =>
    window.matchMedia('(display-mode: standalone)').matches ||
    window.navigator.standalone === true;

// El iPad moderno se presenta como una Mac; se distingue porque es táctil.
export const esIOS =
    /iPad|iPhone|iPod/.test(window.navigator.userAgent) ||
    (window.navigator.platform === 'MacIntel' &&
        window.navigator.maxTouchPoints > 1);

let estado = { pedido: null, instalada: esStandalone() };
const oyentes = new Set();

const cambiar = (cambios) => {
    estado = { ...estado, ...cambios };
    oyentes.forEach((avisar) => avisar());
};

window.addEventListener('beforeinstallprompt', (event) => {
    // Sin el cartel propio del navegador: se ofrece con nuestro botón.
    event.preventDefault();
    cambiar({ pedido: event });
});

window.addEventListener('appinstalled', () =>
    cambiar({ pedido: null, instalada: true }),
);

const suscribir = (avisar) => {
    oyentes.add(avisar);
    return () => oyentes.delete(avisar);
};

/** Abre el cartel de instalación del navegador (se puede usar una sola vez). */
async function instalar() {
    const { pedido } = estado;
    if (!pedido) return;

    await pedido.prompt();
    await pedido.userChoice;
    cambiar({ pedido: null });
}

const estaPospuesto = () => {
    try {
        return Date.now() < Number(localStorage.getItem(CLAVE));
    } catch (e) {
        return false;
    }
};

export function useInstalar() {
    const { pedido, instalada } = useSyncExternalStore(suscribir, () => estado);
    const [pospuesto, setPospuesto] = useState(estaPospuesto);

    const posponer = () => {
        try {
            localStorage.setItem(CLAVE, String(Date.now() + TREINTA_DIAS));
        } catch (e) {
            // Sin almacenamiento, se oculta solo mientras dure la pantalla.
        }
        setPospuesto(true);
    };

    return {
        instalada,
        puedeInstalar: !!pedido,
        instalar,
        pospuesto,
        posponer,
    };
}
