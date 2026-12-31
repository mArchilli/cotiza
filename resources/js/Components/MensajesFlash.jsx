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
            className="pointer-events-none fixed inset-x-4 bottom-4 z-40 flex justify-center sm:justify-end"
        >
            <AnimatePresence>
                {mensaje && (
                    <motion.div
                        initial={{ opacity: 0, y: 16 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={{ opacity: 0, y: 16 }}
                        transition={{ duration: 0.2 }}
                        className="pointer-events-auto w-full max-w-sm"
                    >
                        <Aviso
                            tipo={mensaje.tipo}
                            className="flex items-start justify-between gap-3 shadow-lg"
                        >
                            <span>{mensaje.texto}</span>
                            <button
                                type="button"
                                onClick={() => setMensaje(null)}
                                aria-label="Cerrar mensaje"
                                className="-my-1 -me-2 shrink-0 rounded px-2 py-1 text-lg leading-none focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                            >
                                ×
                            </button>
                        </Aviso>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}
