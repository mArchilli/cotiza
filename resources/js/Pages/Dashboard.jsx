import EncabezadoPagina from '@/Components/EncabezadoPagina';
import EstadoVacio from '@/Components/EstadoVacio';
import Insignia from '@/Components/Insignia';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatMes } from '@/lib/formato';
import { Head, Link, usePage } from '@inertiajs/react';

export default function Dashboard({ preciarios }) {
    const user = usePage().props.auth.user;

    return (
        <AuthenticatedLayout
            header={<EncabezadoPagina titulo={`¡Hola, ${user.name}!`} />}
        >
            <Head title="Inicio" />

            <div className="grid gap-6 lg:grid-cols-2">
                <EstadoVacio
                    titulo="Presupuestos"
                    descripcion="Acá vas a ver los presupuestos que armes."
                />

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
            </div>
        </AuthenticatedLayout>
    );
}
