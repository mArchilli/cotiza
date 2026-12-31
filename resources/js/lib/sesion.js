/*
 * Con la sesión vencida y la pantalla abierta (una app instalada que quedó de
 * ayer), el primer guardado llega con el token viejo y el servidor responde
 * 419. Se pide un token nuevo y se repite el pedido una vez:
 *  - con "Recordarme", ese pedido vuelve a iniciar la sesión y todo sigue;
 *  - sin "Recordarme", la app lleva a la pantalla de ingreso.
 *
 * Vale para axios y para Inertia, que usa la misma instancia.
 */
import axios from 'axios';

axios.interceptors.response.use(undefined, async (error) => {
    const { config, response } = error;

    // Un pedido de datos sin sesión (p. ej. el guardado automático): a ingresar.
    if (response?.status === 401) {
        window.location.assign('/login');
    }

    if (response?.status !== 419 || !config || config.repetido) {
        return Promise.reject(error);
    }

    await axios.get('/sanctum/csrf-cookie');

    config.repetido = true;
    // Para que axios lo arme de nuevo desde la cookie recién recibida.
    delete config.headers['X-XSRF-TOKEN'];

    return axios(config);
});
