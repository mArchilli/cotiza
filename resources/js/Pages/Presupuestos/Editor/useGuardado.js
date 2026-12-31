import { esSinRed, SIN_GUARDAR } from '@/lib/conexion';
import { router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';

/** Primer mensaje que se le puede mostrar a la persona. */
export function mensajeDe(error) {
    if (esSinRed(error)) return SIN_GUARDAR;

    const { status, data } = error.response ?? {};

    if (status === 422) return Object.values(data.errors ?? {})[0]?.[0];
    // Aprobado mientras se editaba (por ejemplo, desde otra pestaña).
    if (status === 423) return data.message;
    if (status === 429) return 'Hiciste muchos cambios seguidos. Esperá un momento.';
    if (status === 401 || status === 419) return 'Se venció la sesión. Recargá la página.';

    return 'No se pudo guardar. Revisá la conexión y volvé a intentar.';
}

/**
 * Manda los cambios de a uno y en orden, para que una respuesta vieja no pise a
 * una nueva. Cada respuesta actualiza los ítems y los totales de la página.
 */
export default function useGuardado() {
    const cola = useRef(Promise.resolve());
    const pendientes = useRef(0);
    const montado = useRef(true);
    const [estado, setEstado] = useState(null);

    useEffect(() => {
        montado.current = true;

        return () => (montado.current = false);
    }, []);

    const enviar = useCallback((pedido) => {
        pendientes.current += 1;
        setEstado('guardando');

        const resultado = cola.current.then(pedido).then(({ data }) => {
            if (montado.current) {
                router.replace({
                    props: (props) => ({
                        ...props,
                        // Sin esto se repetiría el mensaje de la última visita.
                        flash: {},
                        totales: data.totales,
                        rubros: data.rubros,
                    }),
                    preserveState: true,
                    preserveScroll: true,
                });
            }

            return data;
        });

        cola.current = resultado.catch(() => {});
        resultado.then(
            () => {
                pendientes.current -= 1;
                if (pendientes.current === 0) setEstado('guardado');
            },
            () => {
                pendientes.current -= 1;
                setEstado('error');
            },
        );

        return resultado;
    }, []);

    // Para esperar a que termine lo que se está guardando.
    const esperar = useCallback(() => cola.current, []);

    return { estado, enviar, esperar };
}
