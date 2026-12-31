import { usePage } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import { useEffect, useState } from 'react';
import Aviso from './Aviso';

const DURACION_MS = 5000;

/**
 * Muestra los mensajes flash que manda el servidor:
 * ->with('exito', '...') o ->with('error', '...').
 */
export default function MensajesFlash() {
    const { flash } = usePage().props;
    const [mensaje, setMensaje] = useState(null);

    useEffect(() => {
        if (flash?.error) {
            setMensaje({ tipo: 'peligro', texto: flash.error });
        } else if (flash?.exito) {
            setMensaje({ tipo: 'exito', texto: flash.exito });
        }
    }, [flash]);

    // Los errores quedan hasta que se cierran a mano.
    useEffect(() => {
        if (mensaje?.tipo !== 'exito') return;

        const temporizador = setTimeout(() => setMensaje(null), DURACION_MS);

        return () => clearTimeout(temporizador);
    }, [mensaje]);

    return (
        <div
            aria-live="polite"
            className="pointer-events-none fixed left-[max(1rem,env(safe-area-inset-left))] right-[max(1rem,env(safe-area-inset-right))] top-[calc(env(safe-area-inset-top)+1rem)] z-40 flex justify-center sm:justify-end print:hidden"
        >
            <AnimatePresence>
                {mensaje && (
                    <motion.div
                        initial={{ opacity: 0, y: -16 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={{ opacity: 0, y: -16 }}
                        transition={{ duration: 0.2 }}
                        className="pointer-events-auto w-full max-w-sm"
                    >
                        <Aviso
                            tipo={mensaje.tipo}
                            className="flex flex-wrap items-center justify-between gap-3 shadow-lg"
                        >
                            <span>{mensaje.texto}</span>
                            <button
                                type="button"
                                onClick={() => setMensaje(null)}
                                className="enlace ms-auto"
                            >
                                Cerrar
                            </button>
                        </Aviso>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}
