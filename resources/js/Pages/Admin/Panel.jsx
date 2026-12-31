import EncabezadoPagina from '@/Components/EncabezadoPagina';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function Panel() {
    return (
        <AuthenticatedLayout
            header={<EncabezadoPagina titulo="Panel de administración" />}
        >
            <Head title="Panel de administración" />

            <Tarjeta>
                <p className="text-texto-700">
                    Desde acá vas a administrar preciarios y contratistas.
                </p>
            </Tarjeta>
        </AuthenticatedLayout>
    );
}
