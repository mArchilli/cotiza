import Aviso from '@/Components/Aviso';
import EncabezadoPagina from '@/Components/EncabezadoPagina';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import Select from '@/Components/Select';
import Tarjeta from '@/Components/Tarjeta';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatMes } from '@/lib/formato';
import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export default function Configurar({
    importacion,
    hojas,
    hoja,
    mesBase,
    mesDetectado,
    errorLectura,
}) {
    const { data, setData, patch, processing, errors } = useForm({
        hoja: hoja ?? '',
        mes_base: mesBase,
    });
    const [leyendo, setLeyendo] = useState(false);

    // Al cambiar de hoja se vuelve a detectar el mes base.
    useEffect(() => {
        setData({ hoja: hoja ?? '', mes_base: mesBase });
    }, [hoja, mesBase]);

    const cambiarHoja = (nueva) => {
        setData('hoja', nueva);
        setLeyendo(true);
        router.get(
            route('admin.importaciones.configurar', importacion.id),
            { hoja: nueva },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: () => setLeyendo(false),
            },
        );
    };

    const enviar = (e) => {
        e.preventDefault();
        patch(route('admin.importaciones.guardar-configuracion', importacion.id));
    };

    return (
        <AuthenticatedLayout
            header={<EncabezadoPagina titulo="Hoja y mes base" />}
        >
            <Head title="Hoja y mes base" />

            <Tarjeta className="max-w-xl">
                <p className="break-words text-sm text-texto-600">
                    {importacion.preciario} · {importacion.archivo}
                </p>

                {errorLectura && (
                    <Aviso tipo="peligro" className="mt-4">
                        {errorLectura}
                    </Aviso>
                )}

                <form onSubmit={enviar} className="mt-5 space-y-5">
                    {hojas.length > 0 && (
                        <div>
                            <InputLabel htmlFor="hoja" value="Hoja" />
                            <Select
                                id="hoja"
                                value={data.hoja}
                                onChange={(e) => cambiarHoja(e.target.value)}
                                className="mt-1 block w-full"
                            >
                                {hojas.map((nombre) => (
                                    <option key={nombre} value={nombre}>
                                        {nombre}
                                    </option>
                                ))}
                            </Select>
                            <InputError message={errors.hoja} className="mt-2" />
                        </div>
                    )}

                    <div>
                        <InputLabel htmlFor="mes_base" value="Mes base" />
                        <TextInput
                            id="mes_base"
                            type="month"
                            required
                            value={data.mes_base}
                            onChange={(e) =>
                                setData('mes_base', e.target.value)
                            }
                            className="mt-1 block w-full"
                        />
                        <p className="mt-1 text-sm text-texto-600">
                            {mesDetectado
                                ? `Detectado en el archivo: ${formatMes(mesDetectado)}.`
                                : 'No se detectó en el archivo.'}
                        </p>
                        <InputError message={errors.mes_base} className="mt-2" />
                        <InputError message={errors.archivo} className="mt-2" />
                    </div>

                    <PrimaryButton
                        disabled={processing || leyendo || !!errorLectura}
                    >
                        Ver vista previa
                    </PrimaryButton>
                </form>
            </Tarjeta>
        </AuthenticatedLayout>
    );
}
