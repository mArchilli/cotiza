import EncabezadoPagina from '@/Components/EncabezadoPagina';
import { claseBotonPrimario } from '@/Components/PrimaryButton';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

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
                <Link
                    href={route('admin.preciarios')}
                    className={`${claseBotonPrimario} mt-5`}
                >
                    Ir a preciarios
                </Link>
            </Tarjeta>
        </AuthenticatedLayout>
    );
}
