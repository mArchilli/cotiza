import ModalConfirmacion from '@/Components/ModalConfirmacion';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import { router } from '@inertiajs/react';
import { useState } from 'react';

const dia = (iso) =>
    new Intl.DateTimeFormat('es-AR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(new Date(iso));

/** "Aprobado el …" y el único camino para volver a cambiarlo. */
export default function AvisoAprobado({ presupuesto }) {
    const [confirmar, setConfirmar] = useState(false);
    const [enviando, setEnviando] = useState(false);

    return (
        <>
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border-2 border-exito-300 bg-exito-50 px-4 py-3 text-exito-800 print:hidden">
                <p className="text-xl font-bold">
                    ✓ Aprobado el {dia(presupuesto.aprobadoAt)}
                </p>
                <SecondaryButton onClick={() => setConfirmar(true)}>
                    Editar
                </SecondaryButton>
            </div>

            <ModalConfirmacion
                show={confirmar}
                titulo="¿Editar este presupuesto?"
                onClose={() => setConfirmar(false)}
                boton={
                    <PrimaryButton
                        type="button"
                        disabled={enviando}
                        onClick={() =>
                            router.post(
                                route('presupuestos.reabrir', presupuesto.id),
                                {},
                                {
                                    onStart: () => setEnviando(true),
                                    onFinish: () => {
                                        setEnviando(false);
                                        setConfirmar(false);
                                    },
                                },
                            )
                        }
                    >
                        Sí, editar
                    </PrimaryButton>
                }
            >
                <p>
                    Si lo editás, vuelve a borrador y vas a tener que aprobarlo
                    de nuevo.
                </p>
            </ModalConfirmacion>
        </>
    );
}
