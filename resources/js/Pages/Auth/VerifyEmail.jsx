import Aviso from '@/Components/Aviso';
import PrimaryButton from '@/Components/PrimaryButton';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function VerifyEmail({ status }) {
    const { post, processing } = useForm({});

    const submit = (e) => {
        e.preventDefault();

        post(route('verification.send'));
    };

    return (
        <GuestLayout>
            <Head title="Verificar correo" />

            <h1 className="mb-6 text-2xl font-bold">Verificar correo</h1>

            <div className="mb-4 text-sm text-texto-600">
                Antes de seguir, verificá tu correo con el enlace que te enviamos. Si no te llegó, te mandamos otro.
            </div>

            {status === 'verification-link-sent' && (
                <Aviso className="mb-4">
                    Te enviamos un nuevo enlace de verificación a tu correo.
                </Aviso>
            )}

            <form onSubmit={submit}>
                <div className="mt-6 flex flex-col items-center gap-4">
                    <PrimaryButton disabled={processing}>
                        Reenviar correo de verificación
                    </PrimaryButton>

                    <Link
                        href={route('logout')}
                        method="post"
                        as="button"
                        className="rounded text-sm font-semibold text-primario-700 underline hover:text-primario-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                    >
                        Cerrar sesión
                    </Link>
                </div>
            </form>
        </GuestLayout>
    );
}
