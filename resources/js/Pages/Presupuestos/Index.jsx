import EncabezadoPagina from '@/Components/EncabezadoPagina';
import EstadoVacio from '@/Components/EstadoVacio';
import Importe from '@/Components/Importe';
import InputLabel from '@/Components/InputLabel';
import Insignia from '@/Components/Insignia';
import Paginacion from '@/Components/Paginacion';
import { claseBotonPrimario } from '@/Components/PrimaryButton';
import Select from '@/Components/Select';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatDia, formatFecha } from '@/lib/formato';
import { Head, Link, router } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { useEffect, useRef, useState } from 'react';
import InsigniaPreciario from './InsigniaPreciario';

const ESTADOS = {
    borrador: ['alerta', 'Borrador'],
    aprobado: ['exito', 'Aprobado'],
};

function InsigniaEstado({ estado }) {
    const [tono, texto] = ESTADOS[estado];

    return <Insignia tono={tono}>{texto}</Insignia>;
}

export default function Index({ presupuestos, preciarios, filtros }) {
    const [buscar, setBuscar] = useState(filtros.buscar);
    const [preciario, setPreciario] = useState(filtros.preciario);
    const [estado, setEstado] = useState(filtros.estado);
    const primera = useRef(true);

    // Filtra al dejar de escribir; siempre vuelve a la primera página.
    useEffect(() => {
        if (primera.current) {
            primera.current = false;
            return;
        }

        const espera = setTimeout(() => {
            router.get(
                route('presupuestos.index'),
                {
                    ...(buscar && { buscar }),
                    ...(preciario && { preciario }),
                    ...(estado && { estado }),
                },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);

        return () => clearTimeout(espera);
    }, [buscar, preciario, estado]);

    const nuevo = (
        <Link
            href={route('presupuestos.create')}
            className={claseBotonPrimario}
        >
            Nuevo presupuesto
        </Link>
    );
    const filtrando = !!(filtros.buscar || filtros.preciario || filtros.estado);
    const filas = presupuestos.data;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <EncabezadoPagina titulo="Mis presupuestos" />
                    {nuevo}
                </div>
            }
        >
            <Head title="Mis presupuestos" />

            {!filtrando && presupuestos.total === 0 ? (
                <EstadoVacio
                    titulo="Presupuestos"
                    descripcion="Acá vas a ver los presupuestos que armes."
                >
                    {nuevo}
                </EstadoVacio>
            ) : (
                <>
                    <div className="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_16rem_12rem]">
                        <div className="sm:col-span-2 lg:col-span-1">
                            <InputLabel
                                htmlFor="buscar"
                                value="Buscar por escuela o localidad"
                            />
                            <TextInput
                                id="buscar"
                                type="search"
                                value={buscar}
                                onChange={(e) => setBuscar(e.target.value)}
                                className="mt-1 block w-full"
                            />
                        </div>
                        <div>
                            <InputLabel htmlFor="preciario" value="Preciario" />
                            <Select
                                id="preciario"
                                value={preciario}
                                onChange={(e) => setPreciario(e.target.value)}
                                className="mt-1 block w-full"
                            >
                                <option value="">Todos</option>
                                {preciarios.map((p) => (
                                    <option key={p.slug} value={p.slug}>
                                        {p.nombre}
                                    </option>
                                ))}
                            </Select>
                        </div>
                        <div>
                            <InputLabel htmlFor="estado" value="Estado" />
                            <Select
                                id="estado"
                                value={estado}
                                onChange={(e) => setEstado(e.target.value)}
                                className="mt-1 block w-full"
                            >
                                <option value="">Todos</option>
                                {Object.entries(ESTADOS).map(([valor, [, texto]]) => (
                                    <option key={valor} value={valor}>
                                        {texto}
                                    </option>
                                ))}
                            </Select>
                        </div>
                    </div>

                    {filas.length === 0 && (
                        <p className="rounded-xl border border-superficie-300 bg-superficie-50 p-6 text-center text-texto-600">
                            Ningún presupuesto coincide con la búsqueda.
                        </p>
                    )}

                    {/* Celular: tarjetas */}
                    <ul className="space-y-3 xl:hidden">
                        {filas.map((p) => (
                            <motion.li
                                key={p.id}
                                initial={{ opacity: 0, y: 8 }}
                                animate={{ opacity: 1, y: 0 }}
                                transition={{ duration: 0.2 }}
                            >
                                <Link
                                    href={route('presupuestos.show', p.id)}
                                    className="block rounded-xl border border-superficie-300 bg-superficie-50 p-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                                >
                                    <div className="flex items-center justify-between gap-3">
                                        <span className="text-sm font-bold tabular-nums text-texto-600">
                                            {p.etiqueta}
                                        </span>
                                        <InsigniaPreciario
                                            slug={p.preciarioSlug}
                                            nombre={p.preciario}
                                        />
                                    </div>
                                    <p className="mt-1 break-words font-bold">
                                        {p.escuela}
                                    </p>
                                    <InsigniaEstado estado={p.estado} />
                                    <p className="break-words text-sm">
                                        {p.localidad} · {formatDia(p.fecha)}
                                    </p>
                                    <Importe
                                        valor={p.total}
                                        className="mt-2 text-lg font-bold"
                                    />
                                    <p className="text-right text-xs text-texto-600">
                                        Modificado {formatFecha(p.modificado)}
                                    </p>
                                </Link>
                            </motion.li>
                        ))}
                    </ul>

                    {/* Escritorio: tabla */}
                    {filas.length > 0 && (
                        <div className="hidden overflow-x-auto rounded-xl border border-superficie-300 bg-superficie-50 xl:block">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-superficie-300 text-texto-600">
                                    <tr>
                                        {[
                                            'Número',
                                            'Escuela',
                                            'Localidad',
                                            'Fecha',
                                            'Preciario',
                                            'Estado',
                                            'Total',
                                            'Última modificación',
                                        ].map((t) => (
                                            <th
                                                key={t}
                                                scope="col"
                                                className={`px-4 py-3 font-semibold ${t === 'Total' ? 'text-right' : ''}`}
                                            >
                                                {t}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-superficie-300">
                                    {filas.map((p) => (
                                        <motion.tr
                                            key={p.id}
                                            initial={{ opacity: 0 }}
                                            animate={{ opacity: 1 }}
                                            transition={{ duration: 0.2 }}
                                            className="hover:bg-superficie-100"
                                        >
                                            <td className="whitespace-nowrap px-4 py-3 tabular-nums">
                                                {p.etiqueta}
                                            </td>
                                            <td className="break-words px-4 py-3">
                                                <Link
                                                    href={route(
                                                        'presupuestos.show',
                                                        p.id,
                                                    )}
                                                    className="enlace"
                                                >
                                                    {p.escuela}
                                                </Link>
                                            </td>
                                            <td className="break-words px-4 py-3">
                                                {p.localidad}
                                            </td>
                                            <td className="px-4 py-3 tabular-nums">
                                                {formatDia(p.fecha)}
                                            </td>
                                            <td className="px-4 py-3">
                                                <InsigniaPreciario
                                                    slug={p.preciarioSlug}
                                                    nombre={p.preciario}
                                                />
                                            </td>
                                            <td className="px-4 py-3">
                                                <InsigniaEstado estado={p.estado} />
                                            </td>
                                            <td className="px-4 py-3">
                                                <Importe
                                                    valor={p.total}
                                                    className="font-semibold"
                                                />
                                            </td>
                                            <td className="px-4 py-3">
                                                {formatFecha(p.modificado)}
                                            </td>
                                        </motion.tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    <Paginacion pagina={presupuestos} />
                </>
            )}
        </AuthenticatedLayout>
    );
}
