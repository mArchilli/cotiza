import EncabezadoPagina from '@/Components/EncabezadoPagina';
import EstadoVacio from '@/Components/EstadoVacio';
import Insignia from '@/Components/Insignia';
import InputLabel from '@/Components/InputLabel';
import Paginacion from '@/Components/Paginacion';
import { claseBotonPrimario } from '@/Components/PrimaryButton';
import Select from '@/Components/Select';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatFecha } from '@/lib/formato';
import { Head, Link, router } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { useEffect, useRef, useState } from 'react';

const acceso = (fecha) => (fecha ? formatFecha(fecha) : 'Nunca ingresó');

function Estado({ activo }) {
    return (
        <Insignia tono={activo ? 'exito' : 'peligro'}>
            {activo ? 'Activo' : 'Desactivado'}
        </Insignia>
    );
}

export default function Index({ contratistas, filtros }) {
    const [buscar, setBuscar] = useState(filtros.buscar);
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
                route('admin.contratistas'),
                {
                    ...(buscar && { buscar }),
                    ...(estado && { estado }),
                },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);

        return () => clearTimeout(espera);
    }, [buscar, estado]);

    const nuevo = (
        <Link
            href={route('admin.contratistas.create')}
            className={claseBotonPrimario}
        >
            Nuevo contratista
        </Link>
    );
    const filtrando = !!(filtros.buscar || filtros.estado);
    const filas = contratistas.data;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <EncabezadoPagina titulo="Contratistas" />
                    {nuevo}
                </div>
            }
        >
            <Head title="Contratistas" />

            {!filtrando && contratistas.total === 0 ? (
                <EstadoVacio
                    titulo="Contratistas"
                    descripcion="Creá la primera cuenta y le llega la invitación por correo."
                >
                    {nuevo}
                </EstadoVacio>
            ) : (
                <>
                    <div className="mb-4 grid gap-3 sm:grid-cols-[1fr_14rem]">
                        <div>
                            <InputLabel
                                htmlFor="buscar"
                                value="Buscar por nombre, empresa o correo"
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
                            <InputLabel htmlFor="estado" value="Estado" />
                            <Select
                                id="estado"
                                value={estado}
                                onChange={(e) => setEstado(e.target.value)}
                                className="mt-1 block w-full"
                            >
                                <option value="">Todos</option>
                                <option value="activos">Activos</option>
                                <option value="desactivados">
                                    Desactivados
                                </option>
                            </Select>
                        </div>
                    </div>

                    {filas.length === 0 && (
                        <p className="rounded-xl border border-superficie-300 bg-superficie-50 p-6 text-center text-texto-600">
                            Ningún contratista coincide con la búsqueda.
                        </p>
                    )}

                    {/* Celular: tarjetas */}
                    <ul className="space-y-3 md:hidden">
                        {filas.map((c) => (
                            <motion.li
                                key={c.id}
                                initial={{ opacity: 0, y: 8 }}
                                animate={{ opacity: 1, y: 0 }}
                                transition={{ duration: 0.2 }}
                            >
                                <Link
                                    href={route('admin.contratistas.edit', c.id)}
                                    className="block rounded-xl border border-superficie-300 bg-superficie-50 p-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <p className="min-w-0 break-words font-bold">
                                            {c.nombre}
                                        </p>
                                        <Estado activo={c.activo} />
                                    </div>
                                    {c.empresa && (
                                        <p className="break-words text-sm">
                                            {c.empresa}
                                        </p>
                                    )}
                                    <p className="break-all text-sm text-texto-600">
                                        {c.email}
                                    </p>
                                    <p className="mt-2 text-sm text-texto-600">
                                        Último acceso: {acceso(c.ultimoAcceso)}
                                        <br />
                                        Alta: {formatFecha(c.alta)}
                                    </p>
                                </Link>
                            </motion.li>
                        ))}
                    </ul>

                    {/* Escritorio: tabla */}
                    {filas.length > 0 && (
                        <div className="hidden overflow-x-auto rounded-xl border border-superficie-300 bg-superficie-50 md:block">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-superficie-300 text-texto-600">
                                    <tr>
                                        {[
                                            'Nombre',
                                            'Empresa',
                                            'Correo',
                                            'Estado',
                                            'Último acceso',
                                            'Alta',
                                        ].map((t) => (
                                            <th
                                                key={t}
                                                scope="col"
                                                className="px-4 py-3 font-semibold"
                                            >
                                                {t}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-superficie-300">
                                    {filas.map((c) => (
                                        <motion.tr
                                            key={c.id}
                                            initial={{ opacity: 0 }}
                                            animate={{ opacity: 1 }}
                                            transition={{ duration: 0.2 }}
                                            className="hover:bg-superficie-100"
                                        >
                                            <td className="px-4 py-3">
                                                <Link
                                                    href={route(
                                                        'admin.contratistas.edit',
                                                        c.id,
                                                    )}
                                                    className="rounded font-bold text-primario-700 underline focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                                                >
                                                    {c.nombre}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-3">
                                                {c.empresa ?? '—'}
                                            </td>
                                            <td className="break-all px-4 py-3">
                                                {c.email}
                                            </td>
                                            <td className="px-4 py-3">
                                                <Estado activo={c.activo} />
                                            </td>
                                            <td className="px-4 py-3">
                                                {acceso(c.ultimoAcceso)}
                                            </td>
                                            <td className="px-4 py-3">
                                                {formatFecha(c.alta)}
                                            </td>
                                        </motion.tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    <Paginacion pagina={contratistas} />
                </>
            )}
        </AuthenticatedLayout>
    );
}
