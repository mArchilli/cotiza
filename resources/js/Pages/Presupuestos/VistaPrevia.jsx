import EncabezadoPagina from '@/Components/EncabezadoPagina';
import GuiaPasos from '@/Components/GuiaPasos';
import { claseBotonPrimario } from '@/Components/PrimaryButton';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatDia, formatMes, formatPesos } from '@/lib/formato';
import { Head, Link } from '@inertiajs/react';

/** Provisoria: la vista previa completa se arma en la fase 12. */
export default function VistaPrevia({ presupuesto, total }) {
    return (
        <AuthenticatedLayout
            header={
                <>
                    <GuiaPasos actual={3} />
                    <p className="font-bold tabular-nums text-texto-600">
                        {presupuesto.etiqueta}
                    </p>
                    <EncabezadoPagina titulo="Revisar y terminar" />
                </>
            }
        >
            <Head title={`Revisar ${presupuesto.etiqueta}`} />

            <Tarjeta className="max-w-3xl">
                <dl className="space-y-3">
                    {[
                        ['Escuela', presupuesto.escuela],
                        ['Localidad', presupuesto.localidad],
                        ['Fecha', formatDia(presupuesto.fecha)],
                        [
                            'Precios usados',
                            `${presupuesto.preciario}, mes base ${formatMes(presupuesto.mesBase)}`,
                        ],
                    ].map(([nombre, valor]) => (
                        <div key={nombre}>
                            <dt className="text-texto-600">{nombre}</dt>
                            <dd className="break-words text-lg font-bold">
                                {valor || '—'}
                            </dd>
                        </div>
                    ))}
                    <div className="border-t border-superficie-300 pt-3">
                        <dt className="font-bold">Total</dt>
                        <dd className="break-words text-3xl font-bold tabular-nums text-acento-700">
                            {formatPesos(total)}
                        </dd>
                    </div>
                </dl>

                <p className="mt-5 rounded-lg bg-primario-50 px-4 py-3 text-primario-900">
                    La vista previa completa llega en la próxima fase.
                </p>

                <Link
                    href={route('presupuestos.show', presupuesto.id)}
                    className={`mt-5 ${claseBotonPrimario}`}
                >
                    Volver a los ítems
                </Link>
            </Tarjeta>
        </AuthenticatedLayout>
    );
}
