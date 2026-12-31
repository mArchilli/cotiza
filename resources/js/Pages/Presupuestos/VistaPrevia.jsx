import Aviso from '@/Components/Aviso';
import DocumentoPresupuesto from '@/Components/DocumentoPresupuesto';
import EncabezadoPagina from '@/Components/EncabezadoPagina';
import GuiaPasos from '@/Components/GuiaPasos';
import ModalConfirmacion from '@/Components/ModalConfirmacion';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatPesos } from '@/lib/formato';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AvisoAprobado from './AvisoAprobado';
import Exportar from './Exportar';
import PanelAjuste from './PanelAjuste';
import PanelHonorarios from './PanelHonorarios';

export default function VistaPrevia({
    presupuesto,
    documento,
    ajuste,
    honorarios,
}) {
    const { errors } = usePage().props;
    const [confirmar, setConfirmar] = useState(false);
    const [enviando, setEnviando] = useState(false);
    const aprobado = !!presupuesto.aprobadoAt;
    const vacio = (documento.manual ? documento.items : documento.rubros).length === 0;
    const ficha = route('presupuestos.show', presupuesto.id);

    const aprobar = () =>
        router.post(
            route('presupuestos.aprobar', presupuesto.id),
            { total: documento.total },
            {
                onStart: () => setEnviando(true),
                onFinish: () => {
                    setEnviando(false);
                    setConfirmar(false);
                },
            },
        );

    return (
        <AuthenticatedLayout
            header={
                <>
                    {!aprobado && <GuiaPasos actual={3} />}
                    <p className="font-bold tabular-nums text-texto-600">
                        {presupuesto.etiqueta}
                    </p>
                    <EncabezadoPagina titulo="Vista previa" />
                </>
            }
        >
            <Head title={`${presupuesto.etiqueta} ${documento.escuela}`} />

            {aprobado ? (
                <AvisoAprobado presupuesto={presupuesto} />
            ) : (
                <p className="mb-4 text-lg print:hidden">
                    Así va a quedar tu presupuesto. Revisalo y, si está bien,
                    aprobalo.
                </p>
            )}

            {aprobado && <Exportar presupuesto={presupuesto} />}

            <DocumentoPresupuesto documento={documento} />

            <div className="mt-4 space-y-4 print:hidden">
                {!aprobado && (
                    <>
                        <PanelAjuste
                            id={presupuesto.id}
                            total={documento.total}
                            ajuste={ajuste}
                            conHonorarios={!!documento.honorarios}
                        />
                        <PanelHonorarios
                            id={presupuesto.id}
                            totalObra={documento.totalObra}
                            total={documento.total}
                            honorarios={honorarios}
                        />
                    </>
                )}

                {errors.aprobar && (
                    <Aviso tipo="peligro">{errors.aprobar}</Aviso>
                )}
                {!aprobado && vacio && (
                    <Aviso tipo="alerta">
                        Agregá al menos un ítem antes de aprobar.
                    </Aviso>
                )}

                <div className="flex flex-col gap-3 sm:flex-row">
                    {aprobado ? (
                        <Link href={ficha} className="enlace">
                            ← Volver al presupuesto
                        </Link>
                    ) : (
                        <>
                            <PrimaryButton
                                type="button"
                                disabled={vacio}
                                onClick={() => setConfirmar(true)}
                                className="!text-lg"
                            >
                                Aprobar presupuesto
                            </PrimaryButton>
                            <SecondaryButton
                                onClick={() => router.visit(ficha)}
                                className="!text-lg"
                            >
                                Volver a editar
                            </SecondaryButton>
                        </>
                    )}
                </div>
            </div>

            <ModalConfirmacion
                show={confirmar}
                titulo="¿Aprobar el presupuesto?"
                onClose={() => setConfirmar(false)}
                boton={
                    <PrimaryButton
                        type="button"
                        disabled={enviando}
                        onClick={aprobar}
                    >
                        Sí, aprobar
                    </PrimaryButton>
                }
            >
                <p className="break-words">
                    Vas a aprobar el presupuesto por{' '}
                    <strong>{formatPesos(documento.total)}</strong>. Después, si
                    querés cambiar algo, vas a tener que volver a aprobarlo.
                </p>
            </ModalConfirmacion>
        </AuthenticatedLayout>
    );
}
