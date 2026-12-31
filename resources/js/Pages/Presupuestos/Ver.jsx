import DangerButton from '@/Components/DangerButton';
import EncabezadoPagina from '@/Components/EncabezadoPagina';
import Importe from '@/Components/Importe';
import ModalConfirmacion from '@/Components/ModalConfirmacion';
import { claseBotonPrimario } from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatDia, formatMes, formatNumero, formatPesos } from '@/lib/formato';
import { Head, Link, router } from '@inertiajs/react';
import axios from 'axios';
import { motion } from 'framer-motion';
import { useCallback, useState } from 'react';
import BuscadorItems from './Editor/BuscadorItems';
import FilaItem, { columnas } from './Editor/FilaItem';
import ModalItemLibre from './Editor/ModalItemLibre';
import useGuardado from './Editor/useGuardado';

const AVISOS = {
    guardando: 'Guardando…',
    guardado: 'Guardado ✓',
    error: 'Hay cambios sin guardar',
};

function textoAjuste({ ajusteTipo, ajusteValor, diferencia }) {
    const monto = `${Number(diferencia) >= 0 ? '+' : ''}${formatPesos(diferencia)}`;

    return ajusteTipo === 'porcentaje'
        ? `${Number(ajusteValor) >= 0 ? '+' : ''}${formatNumero(ajusteValor)} % (${monto})`
        : monto;
}

export default function Ver({
    presupuesto,
    totales,
    rubros,
    catalogoRubros,
    unidades,
}) {
    const [modal, setModal] = useState(null);
    const [enviando, setEnviando] = useState(false);
    const [enfocar, setEnfocar] = useState(null);
    const { estado, enviar } = useGuardado();
    const enfocado = useCallback(() => setEnfocar(null), []);

    const opciones = {
        onStart: () => setEnviando(true),
        onFinish: () => {
            setEnviando(false);
            setModal(null);
        },
    };

    // Alta desde el buscador o el modal: el foco va a la fila nueva (o a la que ya estaba).
    // Desde el modal hay que esperar a que se cierre: al hacerlo devuelve el foco a su botón.
    const agregar = async (url, datos, espera = 0) => {
        const { fila } = await enviar(() => axios.post(url, datos));
        setTimeout(() => setEnfocar({ id: fila, vez: Date.now() }), espera);
    };

    return (
        <AuthenticatedLayout
            header={
                <>
                    <Link
                        href={route('presupuestos.index')}
                        className="rounded text-sm font-semibold text-primario-700 underline focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                    >
                        ← Mis presupuestos
                    </Link>
                    <p className="mt-2 text-sm font-bold tabular-nums text-texto-600">
                        {presupuesto.etiqueta}
                    </p>
                    <EncabezadoPagina titulo={presupuesto.escuela} />
                    <div className="mt-4 flex flex-wrap gap-3">
                        <Link
                            href={route('presupuestos.edit', presupuesto.id)}
                            className={claseBotonPrimario}
                        >
                            Editar datos
                        </Link>
                        <SecondaryButton
                            disabled={enviando}
                            onClick={() =>
                                router.post(
                                    route(
                                        'presupuestos.duplicar',
                                        presupuesto.id,
                                    ),
                                    {},
                                    opciones,
                                )
                            }
                        >
                            Duplicar
                        </SecondaryButton>
                        <DangerButton
                            type="button"
                            onClick={() => setModal('eliminar')}
                        >
                            Eliminar
                        </DangerButton>
                    </div>
                </>
            }
        >
            <Head title={`${presupuesto.etiqueta} ${presupuesto.escuela}`} />

            <Tarjeta>
                <dl className="grid gap-4 sm:grid-cols-3">
                    {[
                        ['Localidad', presupuesto.localidad],
                        ['Fecha', formatDia(presupuesto.fecha)],
                        [
                            'Preciario',
                            `${presupuesto.preciario}, mes base ${formatMes(presupuesto.mesBase)}`,
                        ],
                    ].map(([nombre, valor]) => (
                        <div key={nombre} className="min-w-0">
                            <dt className="text-sm text-texto-600">{nombre}</dt>
                            <dd className="break-words font-semibold">
                                {valor || '—'}
                            </dd>
                        </div>
                    ))}
                </dl>
            </Tarjeta>

            <div className="mt-6 flex flex-col gap-3 sm:flex-row sm:items-start">
                <div className="min-w-0 flex-1">
                    <BuscadorItems
                        presupuestoId={presupuesto.id}
                        onAgregar={(item_id) =>
                            agregar(
                                route(
                                    'presupuestos.items.store',
                                    presupuesto.id,
                                ),
                                { item_id },
                            )
                        }
                    />
                </div>
                <SecondaryButton
                    onClick={() => setModal('libre')}
                    className="sm:py-4"
                >
                    Agregar ítem libre
                </SecondaryButton>
            </div>

            <div className="mt-4 space-y-4">
                {rubros.length === 0 && (
                    <div className="rounded-xl border-2 border-dashed border-superficie-400 px-4 py-10 text-center">
                        <p className="font-semibold">
                            Este presupuesto todavía no tiene ítems
                        </p>
                        <p className="mt-1 text-sm text-texto-600">
                            Buscalos arriba por código o descripción.
                        </p>
                    </div>
                )}

                {rubros.map((rubro) => (
                    <motion.section
                        key={rubro.id}
                        initial={{ opacity: 0, y: 8 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ duration: 0.2 }}
                        className="rounded-xl border border-superficie-300 bg-superficie-50"
                    >
                        <header className="flex items-start justify-between gap-3 border-b border-superficie-300 px-4 py-3">
                            <h2 className="min-w-0 break-words font-bold">
                                {rubro.numero !== null && `${rubro.numero} · `}
                                {rubro.nombre}
                            </h2>
                            <Importe
                                valor={rubro.subtotal}
                                className="font-bold"
                            />
                        </header>
                        <div
                            aria-hidden="true"
                            className={`hidden border-b border-superficie-300 px-4 py-2 text-xs font-semibold text-texto-600 ${columnas}`}
                        >
                            <span>Ítem</span>
                            <span>Cantidad</span>
                            <span>Precio</span>
                            <span className="text-right">Importe</span>
                            <span />
                        </div>
                        <ul className="divide-y divide-superficie-300">
                            {rubro.items.map((item) => (
                                <FilaItem
                                    key={item.id}
                                    presupuestoId={presupuesto.id}
                                    item={item}
                                    enviar={enviar}
                                    enfocar={enfocar}
                                    onEnfocado={enfocado}
                                />
                            ))}
                        </ul>
                    </motion.section>
                ))}
            </div>

            <div className="sticky bottom-0 z-20 mt-6 rounded-t-xl border border-superficie-300 bg-superficie-50 px-4 py-3 shadow-lg">
                <dl className="flex flex-wrap items-end justify-end gap-x-4 gap-y-1 sm:gap-x-8">
                    <p
                        role="status"
                        className={`min-h-4 w-full text-xs sm:me-auto sm:w-auto sm:self-center ${estado === 'error' ? 'font-bold text-peligro-700' : 'text-texto-600'}`}
                    >
                        {AVISOS[estado]}
                    </p>
                    <div>
                        <dt className="text-xs text-texto-600">Subtotal</dt>
                        <dd className="text-sm font-semibold tabular-nums sm:text-base">
                            {formatPesos(totales.subtotal)}
                        </dd>
                    </div>
                    {totales.ajusteTipo && (
                        <div>
                            <dt className="text-xs text-texto-600">Ajuste</dt>
                            <dd className="text-sm font-semibold tabular-nums sm:text-base">
                                {textoAjuste(totales)}
                            </dd>
                        </div>
                    )}
                    <div className="text-right">
                        <dt className="text-xs font-semibold">Total</dt>
                        <dd className="text-lg font-bold tabular-nums text-acento-700 sm:text-2xl">
                            {formatPesos(totales.total)}
                        </dd>
                    </div>
                </dl>
            </div>

            <ModalItemLibre
                show={modal === 'libre'}
                onClose={() => setModal(null)}
                rubros={catalogoRubros}
                unidades={unidades}
                onAgregar={(datos) =>
                    agregar(
                        route('presupuestos.items.libre', presupuesto.id),
                        datos,
                        350,
                    )
                }
            />

            <ModalConfirmacion
                show={modal === 'eliminar'}
                titulo={`¿Eliminar ${presupuesto.etiqueta}?`}
                onClose={() => setModal(null)}
                boton={
                    <DangerButton
                        type="button"
                        disabled={enviando}
                        onClick={() =>
                            router.delete(
                                route('presupuestos.destroy', presupuesto.id),
                                opciones,
                            )
                        }
                    >
                        Eliminar
                    </DangerButton>
                }
            >
                <p>
                    “{presupuesto.escuela}” deja de aparecer en tus
                    presupuestos.
                </p>
            </ModalConfirmacion>
        </AuthenticatedLayout>
    );
}
