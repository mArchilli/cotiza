import DangerButton from '@/Components/DangerButton';
import ModalConfirmacion from '@/Components/ModalConfirmacion';
import SecondaryButton from '@/Components/SecondaryButton';
import { router } from '@inertiajs/react';
import { useState } from 'react';

/** Copiar y eliminar, al pie de la ficha. */
export default function OtrasOpciones({ id, etiqueta, escuela }) {
    const [eliminar, setEliminar] = useState(false);
    const [enviando, setEnviando] = useState(false);

    const opciones = {
        onStart: () => setEnviando(true),
        onFinish: () => {
            setEnviando(false);
            setEliminar(false);
        },
    };

    return (
        <div className="mt-8 border-t border-superficie-300 pt-4 print:hidden">
            <h2 className="text-lg font-bold">Otras opciones</h2>
            <div className="mt-3 flex flex-col gap-3 sm:flex-row">
                <SecondaryButton
                    disabled={enviando}
                    onClick={() =>
                        router.post(
                            route('presupuestos.duplicar', id),
                            {},
                            opciones,
                        )
                    }
                >
                    Hacer una copia
                </SecondaryButton>
                <SecondaryButton
                    onClick={() => setEliminar(true)}
                    className="!border-peligro-600 !text-peligro-700 hover:!bg-peligro-50"
                >
                    Eliminar presupuesto
                </SecondaryButton>
            </div>

            <ModalConfirmacion
                show={eliminar}
                titulo={`¿Eliminar ${etiqueta}?`}
                onClose={() => setEliminar(false)}
                boton={
                    <DangerButton
                        type="button"
                        disabled={enviando}
                        onClick={() =>
                            router.delete(
                                route('presupuestos.destroy', id),
                                opciones,
                            )
                        }
                    >
                        Sí, eliminar el presupuesto
                    </DangerButton>
                }
            >
                <p>“{escuela}” deja de aparecer en tus presupuestos.</p>
            </ModalConfirmacion>
        </div>
    );
}
