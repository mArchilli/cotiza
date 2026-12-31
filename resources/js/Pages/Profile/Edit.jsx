import EncabezadoPagina from '@/Components/EncabezadoPagina';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';

export default function Edit({ mustVerifyEmail, status, emisor, coloresPdf }) {
    return (
        <AuthenticatedLayout header={<EncabezadoPagina titulo="Mi perfil" />}>
            <Head title="Mi perfil" />

            <div className="space-y-6">
                <Tarjeta>
                    <UpdateProfileInformationForm
                        mustVerifyEmail={mustVerifyEmail}
                        status={status}
                        emisor={emisor}
                        coloresPdf={coloresPdf}
                        className="max-w-xl"
                    />
                </Tarjeta>

                <Tarjeta>
                    <UpdatePasswordForm className="max-w-xl" />
                </Tarjeta>
            </div>
        </AuthenticatedLayout>
    );
}
