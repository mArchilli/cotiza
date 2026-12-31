import EncabezadoPagina from '@/Components/EncabezadoPagina';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import Select from '@/Components/Select';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

const MAXIMO_BYTES = 10 * 1024 * 1024;

export default function Crear({ preciarios }) {
    const { data, setData, post, processing, progress, errors, setError, clearErrors } =
        useForm({ preciario_id: preciarios[0]?.id ?? '', archivo: null });

    const elegir = (archivo) => {
        setData('archivo', archivo);
        clearErrors('archivo');

        // El servidor valida igual; esto evita subir de más.
        if (archivo && archivo.size > MAXIMO_BYTES) {
            setError('archivo', 'El archivo no puede pesar más de 10 MB.');
        }
    };

    const enviar = (e) => {
        e.preventDefault();
        post(route('admin.importaciones.store'));
    };

    return (
        <AuthenticatedLayout
            header={<EncabezadoPagina titulo="Cargar archivo" />}
        >
            <Head title="Cargar archivo" />

            <Tarjeta className="max-w-xl">
                <form onSubmit={enviar} className="space-y-5">
                    <div>
                        <InputLabel htmlFor="preciario_id" value="Preciario" />
                        <Select
                            id="preciario_id"
                            value={data.preciario_id}
                            onChange={(e) =>
                                setData('preciario_id', e.target.value)
                            }
                            className="mt-1 block w-full"
                        >
                            {preciarios.map((preciario) => (
                                <option key={preciario.id} value={preciario.id}>
                                    {preciario.nombre}
                                </option>
                            ))}
                        </Select>
                        <InputError
                            message={errors.preciario_id}
                            className="mt-2"
                        />
                    </div>

                    <div>
                        <InputLabel
                            htmlFor="archivo"
                            value="Archivo (.xlsx o .csv, hasta 10 MB)"
                        />
                        <input
                            id="archivo"
                            type="file"
                            accept=".xlsx,.csv"
                            required
                            onChange={(e) => elegir(e.target.files[0] ?? null)}
                            className="mt-1 block w-full rounded-lg border border-texto-400 bg-white text-sm file:me-3 file:cursor-pointer file:border-0 file:bg-primario-600 file:px-4 file:py-2.5 file:font-semibold file:text-white"
                        />
                        <InputError message={errors.archivo} className="mt-2" />
                    </div>

                    <PrimaryButton
                        disabled={
                            processing || !data.archivo || !!errors.archivo
                        }
                    >
                        {processing
                            ? `Subiendo… ${progress?.percentage ?? ''}%`
                            : 'Subir archivo'}
                    </PrimaryButton>
                </form>
            </Tarjeta>
        </AuthenticatedLayout>
    );
}
