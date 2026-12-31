import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import {
    descartarFallido,
    SIN_CERRAR_SESION,
    SIN_CONEXION,
    SIN_GUARDAR,
    useConectado,
    useEnvioFallido,
} from '@/lib/conexion';
import { AnimatePresence, motion } from 'framer-motion';
import { useState } from 'react';

/** Aviso fijo mientras no hay internet. Se va solo cuando vuelve. */
export function SinConexion({ className = '' }) {
    const conectado = useConectado();

    return (
        <div role="status" className={`print:hidden ${className}`}>
            <AnimatePresence>
                {!conectado && (
                    // MotionConfig reducedMotion="user" deja solo el fundido.
                    <motion.p
                        initial={{ opacity: 0, y: -8 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={{ opacity: 0, y: -8 }}
                        transition={{ duration: 0.2 }}
                        className="border-b-4 border-alerta-600 bg-alerta-100 py-3 pl-[max(1rem,env(safe-area-inset-left))] pr-[max(1rem,env(safe-area-inset-right))] text-center text-lg font-bold text-alerta-900"
                    >
                        {SIN_CONEXION}
                    </motion.p>
                )}
            </AnimatePresence>
        </div>
    );
}

/** El envío que no salió por falta de internet. Lo escrito sigue en la pantalla. */
export function EnvioFallido() {
    const fallido = useEnvioFallido();
    // El último se recuerda para que no cambie el texto mientras se cierra.
    const [ultimo, setUltimo] = useState(fallido);

    if (fallido && fallido !== ultimo) setUltimo(fallido);

    const sesion = ultimo?.cierraSesion;

    return (
        <Modal show={!!fallido} onClose={descartarFallido} maxWidth="md">
            <div role="alert" className="border-t-8 border-peligro-600 p-4 sm:p-6">
                <h2 className="text-xl font-bold text-peligro-800">
                    {sesion ? 'Tu sesión sigue abierta' : 'No hay internet'}
                </h2>
                <p className="mt-3 text-lg font-bold">
                    {sesion ? SIN_CERRAR_SESION : SIN_GUARDAR}
                </p>
                <div className="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    {sesion ? (
                        <PrimaryButton type="button" onClick={descartarFallido}>
                            Entendido
                        </PrimaryButton>
                    ) : (
                        <>
                            <SecondaryButton onClick={descartarFallido}>
                                Volver
                            </SecondaryButton>
                            <PrimaryButton type="button" onClick={() => fallido?.repetir()}>
                                Probar de nuevo
                            </PrimaryButton>
                        </>
                    )}
                </div>
            </div>
        </Modal>
    );
}
