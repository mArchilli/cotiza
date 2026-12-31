import Aviso from '@/Components/Aviso';
import EncabezadoPagina from '@/Components/EncabezadoPagina';
import GuiaPasos from '@/Components/GuiaPasos';
import Importe from '@/Components/Importe';
import SecondaryButton from '@/Components/SecondaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatMes } from '@/lib/formato';
import { Head, Link } from '@inertiajs/react';
import axios from 'axios';
import { motion } from 'framer-motion';
import { useCallback, useState } from 'react';
import BarraTotal from './Editor/BarraTotal';
import BuscadorItems from './Editor/BuscadorItems';
import DatosPresupuesto from './Editor/DatosPresupuesto';
import FilaItem, { columnas } from './Editor/FilaItem';
import ModalCambioPreciario from './Editor/ModalCambioPreciario';
import ModalItemLibre from './Editor/ModalItemLibre';
import useGuardado from './Editor/useGuardado';
import OtrasOpciones from './OtrasOpciones';

export default function Ver({
    presupuesto,
    totales,
    rubros,
    catalogoRubros,
    unidades,
    preciarios,
    preciosNuevos,
}) {
    const [modal, setModal] = useState(null);
    const [enfocar, setEnfocar] = useState(null);
    const { estado, enviar, esperar } = useGuardado();
    const [destino, setDestino] = useState(null);
    const cerrarCambio = useCallback(() => setDestino(null), []);
    const elegirDestino = (id) => setDestino(preciarios.find((p) => p.id === id));

    const irAlItem = (id, campo) => {
        setModal(null);
        // Al cerrarse, el modal devuelve el foco a su botón: se espera.
        setTimeout(() => setEnfocar({ id, campo, vez: Date.now() }), 350);
    };

    const paraRevisar = rubros
        .flatMap((rubro) => rubro.items)
        .filter((item) => item.revisarPrecio);
    const enfocado = useCallback(() => setEnfocar(null), []);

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
                    <Link href={route('presupuestos.index')} className="enlace">
                        ← Mis presupuestos
                    </Link>
                    <div className="mt-2">
                        <GuiaPasos actual={2} />
                    </div>
                    <p className="font-bold tabular-nums text-texto-600">
                        {presupuesto.etiqueta}
                    </p>
                    <EncabezadoPagina titulo={presupuesto.escuela} />
                </>
            }
        >
            <Head title={`${presupuesto.etiqueta} ${presupuesto.escuela}`} />

            {preciosNuevos && (
                <Aviso
                    tipo="alerta"
                    className="mb-4 flex flex-wrap items-center justify-between gap-3"
                >
                    <span>
                        {preciosNuevos.anteriores
                            ? 'Cambiaron los precios vigentes de'
                            : 'Hay precios más nuevos de'}{' '}
                        {presupuesto.preciario}, mes base{' '}
                        {formatMes(preciosNuevos.mesBase)}
                    </span>
                    <SecondaryButton
                        onClick={() => elegirDestino(presupuesto.preciarioId)}
                    >
                        Actualizar precios
                    </SecondaryButton>
                </Aviso>
            )}

            <DatosPresupuesto presupuesto={presupuesto}>
                <div className="mt-4 border-t border-superficie-300 pt-4">
                    <p>
                        Estás usando los precios de{' '}
                        <strong>{presupuesto.preciario}</strong>, mes base{' '}
                        {formatMes(presupuesto.mesBase)}.
                    </p>
                    <div
                        role="group"
                        aria-label="Lista de precios"
                        className="mt-3 grid gap-3 sm:max-w-xl sm:grid-cols-2"
                    >
                        {preciarios.map((p) => {
                            const enUso = p.id === presupuesto.preciarioId;

                            return (
                                <button
                                    key={p.id}
                                    type="button"
                                    aria-pressed={enUso}
                                    disabled={!p.mesBase}
                                    onClick={() => enUso || elegirDestino(p.id)}
                                    className={`rounded-xl border-2 px-4 py-3 text-lg font-bold disabled:cursor-not-allowed disabled:opacity-60 ${enUso ? 'border-primario-700 bg-primario-700 text-white' : 'border-primario-600 bg-superficie-50 text-primario-800 hover:bg-primario-50'}`}
                                >
                                    {p.nombre}
                                    <span className="block text-xs">
                                        {enUso
                                            ? '✓ En uso'
                                            : p.mesBase
                                              ? 'Tocá para cambiar'
                                              : 'Sin precios cargados'}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                </div>
            </DatosPresupuesto>

            <h2 className="mt-8 text-2xl font-bold">Ítems</h2>

            <div className="mt-3">
                <BuscadorItems
                    // Los resultados traen precios: al cambiar de versión, arranca de cero.
                    key={presupuesto.versionId}
                    presupuestoId={presupuesto.id}
                    onAgregar={(item_id) =>
                        agregar(
                            route('presupuestos.items.store', presupuesto.id),
                            { item_id },
                        )
                    }
                />
            </div>

            {paraRevisar.length > 0 && (
                <button
                    type="button"
                    onClick={() =>
                        setEnfocar({
                            id: paraRevisar[0].id,
                            campo: 'precio',
                            vez: Date.now(),
                        })
                    }
                    className="mt-4 w-full rounded-lg border border-alerta-300 bg-alerta-100 px-4 py-3 text-start text-sm font-bold text-alerta-800 underline focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                >
                    {paraRevisar.length === 1
                        ? '1 ítem para revisar'
                        : `${paraRevisar.length} ítems para revisar`}
                </button>
            )}

            <div className="mt-4 space-y-4">
                {rubros.length === 0 && (
                    <div className="rounded-xl border-2 border-dashed border-superficie-400 px-4 py-10 text-center">
                        <p className="font-semibold">
                            Este presupuesto todavía no tiene ítems
                        </p>
                        <p className="mt-1 text-texto-600">
                            Buscalos arriba por código o por nombre.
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
                        <header className="flex flex-wrap items-start justify-between gap-x-3 border-b border-superficie-300 px-4 py-3">
                            <h3 className="min-w-0 break-words text-lg font-bold">
                                {rubro.numero !== null && `${rubro.numero} · `}
                                {rubro.nombre}
                            </h3>
                            <Importe
                                valor={rubro.subtotal}
                                className="ms-auto font-bold"
                            />
                        </header>
                        <div
                            aria-hidden="true"
                            className={`hidden border-b border-superficie-300 px-4 py-2 font-bold text-texto-600 ${columnas}`}
                        >
                            <span>Ítem</span>
                            <span>Cantidad</span>
                            <span className="text-right">Precio</span>
                            <span className="text-right">Importe</span>
                            <span />
                        </div>
                        <ul className="divide-y divide-superficie-300">
                            {rubro.items.map((item) => (
                                <FilaItem
                                    // Al cambiar de versión, la fila vuelve a leer sus datos.
                                    key={`${item.id}-${presupuesto.versionId}`}
                                    presupuestoId={presupuesto.id}
                                    item={item}
                                    rubro={rubro.nombre}
                                    enviar={enviar}
                                    enfocar={enfocar}
                                    onEnfocado={enfocado}
                                />
                            ))}
                        </ul>
                    </motion.section>
                ))}
            </div>

            <SecondaryButton
                onClick={() => setModal('libre')}
                className="mt-4 !w-full !text-lg"
            >
                Agregar ítem que no está en la lista
            </SecondaryButton>

            <OtrasOpciones
                id={presupuesto.id}
                etiqueta={presupuesto.etiqueta}
                escuela={presupuesto.escuela}
            />

            <BarraTotal
                presupuestoId={presupuesto.id}
                totales={totales}
                rubros={rubros}
                estado={estado}
                esperar={esperar}
                onIr={irAlItem}
            />

            <ModalCambioPreciario
                presupuestoId={presupuesto.id}
                destino={destino}
                actualiza={destino?.id === presupuesto.preciarioId}
                esperarGuardado={esperar}
                onClose={cerrarCambio}
            />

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
        </AuthenticatedLayout>
    );
}
