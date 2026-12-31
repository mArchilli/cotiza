import EncabezadoPagina from '@/Components/EncabezadoPagina';
import PrimaryButton from '@/Components/PrimaryButton';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';
import Campos, { vacio } from './Campos';

export default function Crear({ coloresPdf }) {
    const { data, setData, post, processing, errors } = useForm(vacio);

    const enviar = (e) => {
        e.preventDefault();
        post(route('admin.contratistas.store'));
    };

    return (
        <AuthenticatedLayout
            header={<EncabezadoPagina titulo="Nuevo contratista" />}
        >
            <Head title="Nuevo contratista" />

            <Tarjeta className="max-w-xl">
                <form onSubmit={enviar} className="space-y-5">
                    <p className="text-sm text-texto-600">
                        No hace falta una contraseña: le mandamos una invitación
                        por correo para que la elija.
                    </p>
                    <Campos
                        data={data}
                        setData={setData}
                        errors={errors}
                        coloresPdf={coloresPdf}
                    />
                    <PrimaryButton disabled={processing}>
                        {processing ? 'Creando…' : 'Crear y enviar invitación'}
                    </PrimaryButton>
                </form>
            </Tarjeta>
        </AuthenticatedLayout>
    );
}
