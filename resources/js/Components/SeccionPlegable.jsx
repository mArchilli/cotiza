import { AnimatePresence, motion, useReducedMotion } from 'framer-motion';
import { useId, useState } from 'react';
import Insignia from './Insignia';

/** Sección con contador que se abre y se cierra. El contenido se monta al abrir. */
export default function SeccionPlegable({
    titulo,
    cantidad,
    tono = 'neutro',
    abierta = false,
    children,
}) {
    const [abierto, setAbierto] = useState(abierta);
    const sinAnimaciones = useReducedMotion();
    const id = useId();

    return (
        <section className="overflow-hidden rounded-xl border border-superficie-300 bg-superficie-50 shadow-sm">
            <h2>
                <button
                    type="button"
                    onClick={() => setAbierto((valor) => !valor)}
                    aria-expanded={abierto}
                    aria-controls={id}
                    className="flex w-full items-center justify-between gap-3 px-4 py-4 text-start font-semibold hover:bg-superficie-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-acento-500 sm:px-6"
                >
                    <span className="flex flex-wrap items-center gap-2">
                        {titulo}
                        {cantidad !== undefined && (
                            <Insignia tono={cantidad ? tono : 'neutro'}>
                                {cantidad}
                            </Insignia>
                        )}
                    </span>
                    <span aria-hidden="true" className="text-xl text-texto-500">
                        {abierto ? '−' : '+'}
                    </span>
                </button>
            </h2>

            <AnimatePresence initial={false}>
                {abierto && (
                    <motion.div
                        id={id}
                        initial={{ height: 0, opacity: 0 }}
                        animate={{ height: 'auto', opacity: 1 }}
                        exit={{ height: 0, opacity: 0 }}
                        transition={{
                            duration: sinAnimaciones ? 0 : 0.2,
                            ease: 'easeOut',
                        }}
                        className="overflow-hidden"
                    >
                        <div className="border-t border-superficie-300 px-4 py-4 sm:px-6">
                            {children}
                        </div>
                    </motion.div>
                )}
            </AnimatePresence>
        </section>
    );
}
