import { motion } from 'framer-motion';
import { useState } from 'react';
import SecondaryButton from './SecondaryButton';

const PAGINA = 50;
/** Solo las primeras filas entran escalonadas: animar cientos sería lento. */
const CON_RETRASO = 12;

export default function ListaPaginada({
    elementos,
    clave,
    vacio = 'No hay nada para mostrar.',
    children,
}) {
    const [visibles, setVisibles] = useState(PAGINA);

    if (elementos.length === 0) {
        return <p className="text-sm text-texto-600">{vacio}</p>;
    }

    return (
        <>
            <ul className="divide-y divide-superficie-300">
                {elementos.slice(0, visibles).map((elemento, i) => (
                    <motion.li
                        key={clave(elemento)}
                        initial={{ opacity: 0, y: 4 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{
                            duration: 0.15,
                            delay: Math.min(i % PAGINA, CON_RETRASO) * 0.015,
                        }}
                        className="py-3"
                    >
                        {children(elemento)}
                    </motion.li>
                ))}
            </ul>

            {elementos.length > visibles && (
                <SecondaryButton
                    className="mt-3 w-full"
                    onClick={() => setVisibles((n) => n + PAGINA)}
                >
                    Mostrar más ({elementos.length - visibles} restantes)
                </SecondaryButton>
            )}
        </>
    );
}
