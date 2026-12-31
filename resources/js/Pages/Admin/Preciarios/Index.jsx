import DangerButton from '@/Components/DangerButton';
import EncabezadoPagina from '@/Components/EncabezadoPagina';
import Insignia from '@/Components/Insignia';
import ModalConfirmacion from '@/Components/ModalConfirmacion';
import PrimaryButton, { claseBotonPrimario } from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatFecha, formatMes, formatNumero } from '@/lib/formato';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const ESTADOS = {
    vigente: { texto: 'Vigente', tono: 'exito' },
    borrador: { texto: 'Borrador', tono: 'alerta' },
    archivada: { texto: 'Archivada', tono: 'neutro' },
};

const claseLink =
    'rounded text-sm font-semibold text-primario-700 underline hover:text-primario-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500';

export default function Index({ preciarios, pendientes }) {
    // { tipo: 'vigente' | 'eliminar' | 'descartar', id, detalle }
    const [accion, setAccion] = useState(null);
    const [abierto, setAbierto] = useState(false);
    const [enviando, setEnviando] = useState(false);

    // La acción se conserva al cerrar para que el modal no se vacíe al salir.
    const pedir = (nueva) => {
        setAccion(nueva);
        setAbierto(true);
    };

    const ejecutar = () => {
        const rutas = {
            vigente: ['post', 'admin.versiones.vigente'],
            eliminar: ['delete', 'admin.versiones.eliminar'],
            descartar: ['delete', 'admin.importaciones.descartar'],
        };
        const [metodo, ruta] = rutas[accion.tipo];

        setEnviando(true);
        router[metodo](route(ruta, accion.id), {
            preserveScroll: true,
            onFinish: () => {
                setEnviando(false);
                setAbierto(false);
            },
        });
    };

    const modales = {
        vigente: {
            titulo: '¿Marcar como vigente?',
            texto: 'La versión vigente actual de ese preciario pasa a archivada.',
            Boton: PrimaryButton,
            boton: 'Marcar vigente',
        },
        eliminar: {
            titulo: '¿Eliminar el borrador?',
            texto: 'Se borran sus precios. Los ítems y textos que esa carga agregó al catálogo se mantienen.',
            Boton: DangerButton,
            boton: 'Eliminar',
        },
        descartar: {
            titulo: '¿Descartar la carga?',
            texto: 'Se borra el archivo subido y las decisiones que hayas tomado.',
            Boton: DangerButton,
            boton: 'Descartar',
        },
    };
    const modal = modales[accion?.tipo ?? 'vigente'];

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <EncabezadoPagina titulo="Preciarios" />
                    <Link
                        href={route('admin.importaciones.create')}
                        className={claseBotonPrimario}
                    >
                        Cargar archivo
                    </Link>
                </div>
            }
        >
            <Head title="Preciarios" />

            <div className="space-y-6">
                {pendientes.length > 0 && (
                    <Tarjeta className="border-alerta-300">
                        <h2 className="text-lg font-semibold">
                            Cargas sin terminar
                        </h2>
                        <ul className="mt-3 divide-y divide-superficie-300">
                            {pendientes.map((pendiente) => (
                                <li
                                    key={pendiente.id}
                                    className="flex flex-wrap items-center justify-between gap-3 py-3"
                                >
                                    <div className="min-w-0">
                                        <p className="break-words font-semibold">
                                            {pendiente.preciario} ·{' '}
                                            {pendiente.archivo}
                                        </p>
                                        <p className="text-sm text-texto-600">
                                            Subida el{' '}
                                            {formatFecha(pendiente.creadaAt)}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-4">
                                        <Link
                                            className={claseLink}
                                            href={route(
                                                pendiente.configurada
                                                    ? 'admin.importaciones.show'
                                                    : 'admin.importaciones.configurar',
                                                pendiente.id,
                                            )}
                                        >
                                            Retomar
                                        </Link>
                                        <button
                                            type="button"
                                            className={claseLink}
                                            onClick={() =>
                                                pedir({
                                                    tipo: 'descartar',
                                                    id: pendiente.id,
                                                    detalle: pendiente.archivo,
                                                })
                                            }
                                        >
                                            Descartar
                                        </button>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </Tarjeta>
                )}

                {preciarios.map((preciario) => {
                    const vigente = preciario.versiones.find(
                        (version) => version.estado === 'vigente',
                    );

                    return (
                        <Tarjeta key={preciario.id}>
                            <h2 className="text-xl font-semibold">
                                {preciario.nombre}
                            </h2>

                            {vigente ? (
                                <dl className="mt-4 grid gap-4 sm:grid-cols-3">
                                    <Dato nombre="Mes base">
                                        {formatMes(vigente.mesBase)}
                                    </Dato>
                                    <Dato nombre="Partidas con precio">
                                        {formatNumero(vigente.precios, 0)}
                                    </Dato>
                                    <Dato nombre="Confirmada">
                                        {formatFecha(vigente.confirmadaAt)}
                                    </Dato>
                                </dl>
                            ) : (
                                <p className="mt-3 text-texto-600">
                                    Sin versión vigente.
                                </p>
                            )}

                            <h3 className="mt-6 border-t border-superficie-300 pt-4 font-semibold">
                                Historial
                            </h3>

                            {preciario.versiones.length === 0 ? (
                                <p className="mt-2 text-sm text-texto-600">
                                    Todavía no hay versiones cargadas.
                                </p>
                            ) : (
                                <ul className="divide-y divide-superficie-300">
                                    {preciario.versiones.map((version) => (
                                        <li
                                            key={version.id}
                                            className="flex flex-col gap-3 py-4 md:flex-row md:items-center md:justify-between"
                                        >
                                            <div className="min-w-0">
                                                <p className="flex flex-wrap items-center gap-2 font-semibold">
                                                    <Insignia
                                                        tono={
                                                            ESTADOS[version.estado]
                                                                .tono
                                                        }
                                                    >
                                                        {
                                                            ESTADOS[version.estado]
                                                                .texto
                                                        }
                                                    </Insignia>
                                                    {formatMes(version.mesBase)}
                                                    <span className="text-sm font-medium tabular-nums text-texto-600">
                                                        {formatNumero(
                                                            version.precios,
                                                            0,
                                                        )}{' '}
                                                        precios
                                                    </span>
                                                </p>
                                                <p className="mt-1 break-words text-sm text-texto-600">
                                                    {version.archivo ??
                                                        'Sin archivo'}{' '}
                                                    ·{' '}
                                                    {version.cargadaPor ??
                                                        'Desde la consola'}{' '}
                                                    ·{' '}
                                                    {formatFecha(version.creadaAt)}
                                                </p>
                                            </div>

                                            {version.estado !== 'vigente' && (
                                                <div className="flex shrink-0 flex-wrap gap-2">
                                                    <SecondaryButton
                                                        onClick={() =>
                                                            pedir({
                                                                tipo: 'vigente',
                                                                id: version.id,
                                                                detalle: `${preciario.nombre}, ${formatMes(version.mesBase)}`,
                                                            })
                                                        }
                                                    >
                                                        Marcar vigente
                                                    </SecondaryButton>
                                                    {version.estado ===
                                                        'borrador' && (
                                                        <DangerButton
                                                            type="button"
                                                            onClick={() =>
                                                                pedir({
                                                                    tipo: 'eliminar',
                                                                    id: version.id,
                                                                    detalle: `${preciario.nombre}, ${formatMes(version.mesBase)}`,
                                                                })
                                                            }
                                                        >
                                                            Eliminar
                                                        </DangerButton>
                                                    )}
                                                </div>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Tarjeta>
                    );
                })}
            </div>

            <ModalConfirmacion
                show={abierto}
                titulo={modal.titulo}
                onClose={() => setAbierto(false)}
                boton={
                    <modal.Boton
                        type="button"
                        disabled={enviando}
                        onClick={ejecutar}
                    >
                        {modal.boton}
                    </modal.Boton>
                }
            >
                <p className="break-words font-semibold">{accion?.detalle}</p>
                <p>{modal.texto}</p>
            </ModalConfirmacion>
        </AuthenticatedLayout>
    );
}

function Dato({ nombre, children }) {
    return (
        <div>
            <dt className="text-sm text-texto-600">{nombre}</dt>
            <dd className="mt-1 text-lg font-bold tabular-nums">{children}</dd>
        </div>
    );
}
