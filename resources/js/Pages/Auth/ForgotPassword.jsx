import Aviso from '@/Components/Aviso';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function ForgotPassword({ status }) {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    const submit = (e) => {
        e.preventDefault();

        post(route('password.email'));
    };

    return (
        <GuestLayout>
            <Head title="Recuperar contraseña" />

            <h1 className="mb-6 text-2xl font-bold">Recuperar contraseña</h1>

            <div className="mb-4 text-sm text-texto-600">
                ¿Olvidaste tu contraseña? Escribí tu correo y te mandamos un enlace para elegir una nueva.
            </div>

            {status && (
                <Aviso className="mb-4">{status}</Aviso>
            )}

            <form onSubmit={submit}>
                <InputLabel htmlFor="email" value="Correo electrónico" />

                <TextInput
                    id="email"
                    type="email"
                    name="email"
                    value={data.email}
                    className="mt-1 block w-full"
                    isFocused={true}
                    onChange={(e) => setData('email', e.target.value)}
                />

                <InputError message={errors.email} className="mt-2" />

                <PrimaryButton
                    className="mt-6 w-full"
                    disabled={processing}
                >
                    Enviarme el enlace
                </PrimaryButton>

                <div className="mt-4 text-center">
                    <Link
                        href={route('login')}
                        className="rounded text-sm font-semibold text-primario-700 underline hover:text-primario-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                    >
                        Volver a ingresar
                    </Link>
                </div>
            </form>
        </GuestLayout>
    );
}
