import ApplicationLogo from '@/Components/ApplicationLogo';
import PatronGeometrico from '@/Components/PatronGeometrico';
import { claseBotonPrimario } from '@/Components/PrimaryButton';
import TransicionPagina from '@/Components/TransicionPagina';
import { Head, Link, usePage } from '@inertiajs/react';

export default function Welcome() {
    const user = usePage().props.auth.user;

    return (
        <>
            <Head title="Bienvenida" />

            <main className="relative flex min-h-screen items-center justify-center overflow-hidden bg-primario-800 px-6 text-center text-white">
                <PatronGeometrico />

                <TransicionPagina className="relative flex w-full flex-col items-center gap-8">
                    <h1 className="flex w-full justify-center">
                        <ApplicationLogo className="h-auto w-full max-w-xs" />
                    </h1>
                    <p className="max-w-md text-lg text-primario-100">
                        Presupuestos de obra en pesos, a partir de preciarios
                        oficiales.
                    </p>
                    <Link
                        href={route(user ? 'dashboard' : 'login')}
                        className={`${claseBotonPrimario} px-8 py-3 focus-visible:ring-offset-primario-800`}
                    >
                        {user ? 'Ir al inicio' : 'Ingresar'}
                    </Link>
                </TransicionPagina>
            </main>
        </>
    );
}
