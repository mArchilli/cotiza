import EncabezadoPagina from '@/Components/EncabezadoPagina';
import EstadoVacio from '@/Components/EstadoVacio';
import Importe from '@/Components/Importe';
import { claseBotonPrimario } from '@/Components/PrimaryButton';
import Insignia from '@/Components/Insignia';
import TarjetaInstalar from '@/Components/TarjetaInstalar';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatMes } from '@/lib/formato';
import { Head, Link, usePage } from '@inertiajs/react';

export default function Dashboard({
    presupuestos,
    preciarios,
    contratistas,
}) {
    const user = usePage().props.auth.user;

    return (
        <AuthenticatedLayout
            header={<EncabezadoPagina titulo={`¡Hola, ${user.name}!`} />}
        >
            <Head title="Inicio" />

            <TarjetaInstalar className="mb-6" />

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <ResumenPresupuestos {...presupuestos} />

                {preciarios && (
                    <Link
                        href={route('admin.preciarios')}
                        className="rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                    >
                        <Tarjeta className="h-full transition-colors hover:border-primario-400">
                            <h2 className="text-lg font-semibold">
                                Preciarios
                            </h2>
                            <ul className="mt-3 divide-y divide-superficie-300">
                                {preciarios.map((preciario) => (
                                    <li
                                        key={preciario.nombre}
                                        className="flex flex-wrap items-center justify-between gap-2 py-3"
                                    >
                                        <span className="font-semibold">
                                            {preciario.nombre}
                                        </span>
                                        <Insignia
                                            tono={
                                                preciario.mesBase
                                                    ? 'exito'
                                                    : 'neutro'
                                            }
                                        >
                                            {preciario.mesBase
                                                ? `Vigente: ${formatMes(preciario.mesBase)}`
                                                : 'Sin versión vigente'}
                                        </Insignia>
                                    </li>
                                ))}
                            </ul>
                            <p className="mt-3 text-sm font-semibold text-primario-700">
                                Administrar preciarios →
                            </p>
                        </Tarjeta>
                    </Link>
                )}

                {contratistas && (
                    <Link
                        href={route('admin.contratistas')}
                        className="rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                    >
                        <Tarjeta className="h-full transition-colors hover:border-primario-400">
                            <h2 className="text-lg font-semibold">
                                Contratistas
                            </h2>
                            <dl className="mt-3 flex gap-10">
                                <div>
                                    <dt className="text-sm text-texto-600">
                                        Activos
                                    </dt>
                                    <dd className="text-3xl font-bold tabular-nums">
                                        {contratistas.activos}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-sm text-texto-600">
                                        Desactivados
                                    </dt>
                                    <dd className="text-3xl font-bold tabular-nums">
                                        {contratistas.desactivados}
                                    </dd>
                                </div>
                            </dl>
                            <p className="mt-3 text-sm font-semibold text-primario-700">
                                Administrar contratistas →
                            </p>
                        </Tarjeta>
                    </Link>
                )}
            </div>
        </AuthenticatedLayout>
    );
}

function ResumenPresupuestos({ total, ultimos }) {
    const nuevo = (
        <Link
            href={route('presupuestos.create')}
            className={claseBotonPrimario}
        >
            Nuevo presupuesto
        </Link>
    );

    if (total === 0) {
        return (
            <EstadoVacio
                titulo="Presupuestos"
                descripcion="Acá vas a ver los presupuestos que armes."
            >
                {nuevo}
            </EstadoVacio>
        );
    }

    return (
        <Tarjeta className="min-w-0">
            <h2 className="text-lg font-semibold">Presupuestos</h2>
            <p className="mt-2 text-sm text-texto-600">
                <span className="me-2 text-3xl font-bold tabular-nums text-texto-900">
                    {total}
                </span>
                {total === 1 ? 'presupuesto' : 'presupuestos'}
            </p>
            <ul className="mt-3 divide-y divide-superficie-300">
                {ultimos.map((p) => (
                    <li key={p.id}>
                        <Link
                            href={route('presupuestos.show', p.id)}
                            className="flex min-h-12 flex-wrap items-center justify-between gap-x-3 rounded py-3 hover:text-primario-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                        >
                            <span className="min-w-0 break-words font-semibold">
                                {p.etiqueta} · {p.escuela}
                            </span>
                            <Importe valor={p.total} />
                        </Link>
                    </li>
                ))}
            </ul>
            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <Link
                    href={route('presupuestos.index')}
                    className="enlace"
                >
                    Ver todos
                </Link>
                {nuevo}
            </div>
        </Tarjeta>
    );
}
