/*
 * Una clave por envío, para que repetirlo no cree nada dos veces (ver el
 * middleware EnvioUnico). Se pone en axios, que usan tanto Inertia como los
 * pedidos de datos: ninguna pantalla tiene que hacer nada.
 *
 * La clave se conserva mientras el servidor no responda. Así la reusan
 * "Probar de nuevo" y también quien cierra el aviso y vuelve a tocar el mismo
 * botón. Con la respuesta se descarta: agregar dos veces el mismo ítem libre a
 * propósito crea dos.
 */
import axios from 'axios';

const CABECERA = 'Idempotency-Key';

// Contenido del envío -> clave de los que siguen sin respuesta.
const sinRespuesta = new Map();

// crypto.randomUUID no existe sin HTTPS (el celular entrando por la IP de la PC).
const nuevaClave = () =>
    Array.from(crypto.getRandomValues(new Uint8Array(16)), (b) =>
        b.toString(16).padStart(2, '0'),
    ).join('');

const archivo = (valor) =>
    valor instanceof Blob
        ? [valor.name, valor.size, valor.lastModified]
        : valor;

/** Identifica el envío: misma dirección y mismos datos. */
const firmaDe = ({ url, data }) =>
    JSON.stringify(
        [url, data instanceof FormData ? Array.from(data) : data],
        (_, valor) => archivo(valor),
    );

axios.interceptors.request.use((config) => {
    // Un pedido que ya la trae es una repetición (p. ej. tras un 419).
    if (config.method !== 'post' || config.headers[CABECERA]) return config;

    const firma = firmaDe(config);

    if (!sinRespuesta.has(firma)) sinRespuesta.set(firma, nuevaClave());

    config.headers[CABECERA] = sinRespuesta.get(firma);
    config.firmaEnvio = firma;

    return config;
});

/** Con un error del servidor (5xx) o "todavía en curso" (409) no se sabe cómo quedó. */
const resolver = ({ config, status } = {}) => {
    if (status && status < 500 && status !== 409) {
        sinRespuesta.delete(config.firmaEnvio);
    }
};

axios.interceptors.response.use(
    (respuesta) => {
        resolver(respuesta);

        return respuesta;
    },
    (error) => {
        resolver(error.response);

        return Promise.reject(error);
    },
);
