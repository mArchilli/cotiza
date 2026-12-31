import EncabezadoPagina from '@/Components/EncabezadoPagina';
import PrimaryButton from '@/Components/PrimaryButton';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import Formulario, { valoresDe } from './Formulario';

export default function Editar({ presupuesto }) {
    const { data, setData, put, processing, errors } = useForm(
        valoresDe(presupuesto),
    );

    const enviar = (e) => {
        e.preventDefault();
        put(route('presupuestos.update', presupuesto.id));
    };

    return (
        <AuthenticatedLayout
            header={
                <EncabezadoPagina titulo={`Editar ${presupuesto.etiqueta}`} />
            }
        >
            <Head title={`Editar ${presupuesto.etiqueta}`} />

            <Tarjeta className="max-w-3xl">
                <form onSubmit={enviar} className="space-y-5">
                    <Formulario
                        data={data}
                        setData={setData}
                        errors={errors}
                    />
                    <div className="flex flex-wrap items-center gap-4">
                        <PrimaryButton disabled={processing}>
                            Guardar cambios
                        </PrimaryButton>
                        <Link
                            href={route('presupuestos.show', presupuesto.id)}
                            className="rounded text-sm font-semibold text-primario-700 underline focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                        >
                            Cancelar
                        </Link>
                    </div>
                </form>
            </Tarjeta>
        </AuthenticatedLayout>
    );
}
