import EncabezadoPagina from '@/Components/EncabezadoPagina';
import GuiaPasos from '@/Components/GuiaPasos';
import PrimaryButton from '@/Components/PrimaryButton';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatMes } from '@/lib/formato';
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
                <>
                    <GuiaPasos actual={1} />
                    <EncabezadoPagina titulo={`Editar ${presupuesto.etiqueta}`} />
                </>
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
                    {presupuesto.preciario && (
                        <div>
                            <p className="text-sm font-semibold text-texto-800">
                                Preciario
                            </p>
                            <p className="mt-1">
                                {presupuesto.preciario}, mes base{' '}
                                {formatMes(presupuesto.mesBase)}
                            </p>
                            <p className="mt-1 text-sm text-texto-600">
                                Se cambia desde la ficha del presupuesto.
                            </p>
                        </div>
                    )}
                    <div className="flex flex-wrap items-center gap-4">
                        <PrimaryButton disabled={processing}>
                            Guardar cambios
                        </PrimaryButton>
                        <Link
                            href={route('presupuestos.show', presupuesto.id)}
                            className="enlace"
                        >
                            Cancelar
                        </Link>
                    </div>
                </form>
            </Tarjeta>
        </AuthenticatedLayout>
    );
}
