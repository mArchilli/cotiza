import PrimaryButton from '@/Components/PrimaryButton';
import { useConectado } from '@/lib/conexion';
import { formatPesos } from '@/lib/formato';
import { Link, router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { textoAjuste } from '../PanelAjuste';
import ModalTerminar, { problemasDe } from './ModalTerminar';

const AVISOS = {
    guardando: 'Guardando…',
    guardado: 'Guardado ✓',
    error: 'No se pudo guardar, probá de nuevo',
};

/**
 * La barra fija de abajo: el total y "Terminar presupuesto".
 *
 * `sinGuardar` (opcional) devuelve el id de un ítem con algo escrito que no se
 * puede guardar: antes de terminar se va ahí.
 */
export default function BarraTotal({
    presupuestoId,
    totales,
    rubros,
    estado,
    esperar,
    onIr,
    sinGuardar,
    exigeCantidad = false,
}) {
    const conectado = useConectado();
    const [modal, setModal] = useState(false);
    const [terminando, setTerminando] = useState(false);
    // Después de esperar al guardado hay que mirar lo último, no lo del clic.
    const ultimo = useRef({});
    ultimo.current = { rubros, estado };

    const vistaPrevia = () =>
        router.visit(route('presupuestos.vista-previa', presupuestoId));

    const terminar = async () => {
        setTerminando(true);
        await esperar();
        // Un instante para que la pantalla reciba la última respuesta.
        await new Promise((r) => setTimeout(r, 50));
        setTerminando(false);

        const mal = sinGuardar?.();

        if (mal) return onIr(mal);

        const { rubros: actuales, estado: guardado } = ultimo.current;

        if (
            actuales.length === 0 ||
            guardado === 'error' ||
            problemasDe(actuales, exigeCantidad).length > 0
        ) {
            setModal(true);
        } else {
            vistaPrevia();
        }
    };

    return (
        <>
            <div className="sticky bottom-0 z-20 -mx-4 mt-6 border-t-2 border-superficie-400 bg-superficie-50 px-4 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3 sm:mx-0 sm:rounded-t-xl sm:border-x-2">
                <p
                    role="status"
                    className={`text-xs empty:hidden ${estado === 'error' ? 'font-bold text-peligro-700' : 'text-texto-600'}`}
                >
                    {estado === 'error' && !conectado
                        ? 'No se pudo guardar porque no hay internet'
                        : AVISOS[estado]}
                </p>
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div className="min-w-0">
                        {totales.ajusteTipo && (
                            <p className="flex flex-wrap items-center gap-x-3 text-xs tabular-nums text-texto-600">
                                {textoAjuste(
                                    {
                                        tipo: totales.ajusteTipo,
                                        valor: totales.ajusteValor,
                                    },
                                    Number(totales.honorarios) > 0,
                                )}
                                <Link
                                    href={route(
                                        'presupuestos.vista-previa',
                                        presupuestoId,
                                    )}
                                    className="enlace"
                                >
                                    Cambiar en la vista previa
                                </Link>
                            </p>
                        )}
                        <p className="flex flex-wrap items-baseline justify-between gap-x-3 sm:justify-start">
                            <span className="text-lg font-bold">Total</span>
                            <span className="break-all text-2xl font-bold tabular-nums text-acento-700 sm:text-3xl">
                                {formatPesos(totales.total)}
                            </span>
                        </p>
                        {Number(totales.honorarios) > 0 && (
                            <p className="text-xs tabular-nums text-texto-600">
                                Incluye honorarios del representante técnico:{' '}
                                <span className="whitespace-nowrap">
                                    {formatPesos(totales.honorarios)}
                                </span>
                            </p>
                        )}
                    </div>
                    <PrimaryButton
                        type="button"
                        disabled={terminando}
                        onClick={terminar}
                        className="!text-lg"
                    >
                        Terminar presupuesto
                    </PrimaryButton>
                </div>
            </div>

            <ModalTerminar
                show={modal}
                problemas={problemasDe(rubros, exigeCantidad)}
                vacio={rubros.length === 0}
                sinGuardar={estado === 'error'}
                onIr={(id, campo) => {
                    setModal(false);
                    onIr(id, campo);
                }}
                onSeguir={vistaPrevia}
                onClose={() => setModal(false)}
            />
        </>
    );
}
