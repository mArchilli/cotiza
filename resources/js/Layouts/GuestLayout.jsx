import ApplicationLogo from '@/Components/ApplicationLogo';
import { EnvioFallido, SinConexion } from '@/Components/AvisosConexion';
import MensajesFlash from '@/Components/MensajesFlash';
import PatronGeometrico from '@/Components/PatronGeometrico';
import TransicionPagina from '@/Components/TransicionPagina';
import { Link } from '@inertiajs/react';

const claseLogo =
    'inline-flex min-h-12 w-fit items-center rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500';

export default function GuestLayout({ children }) {
    return (
        <div className="flex min-h-screen flex-col bg-fondo-50">
            <div aria-hidden="true" className="franja-superior lg:hidden" />

            <SinConexion className="sticky top-0 z-30" />

            <div className="flex flex-1">
            <aside className="relative hidden w-1/2 flex-col justify-between gap-10 overflow-hidden bg-primario-800 p-12 text-white lg:flex">
                <PatronGeometrico />

                <Link href="/" className={`relative ${claseLogo}`}>
                    <ApplicationLogo className="h-11 w-auto" />
                </Link>

                <p className="relative max-w-md font-titulo text-4xl font-semibold leading-tight">
                    Armá presupuestos de obra con los preciarios oficiales a
                    mano.
                </p>

                <span
                    aria-hidden="true"
                    className="relative h-1.5 w-20 rounded-full bg-acento-500"
                />
            </aside>

            <main className="flex flex-1 flex-col items-center justify-center px-5 py-10 pl-[max(1.25rem,env(safe-area-inset-left))] pr-[max(1.25rem,env(safe-area-inset-right))]">
                <TransicionPagina className="w-full max-w-sm">
                    <div className="mb-8 flex justify-center lg:hidden">
                        <Link
                            href="/"
                            className={`max-w-full text-primario-800 ${claseLogo}`}
                        >
                            <ApplicationLogo className="h-11 w-auto" />
                        </Link>
                    </div>

                    {children}
                </TransicionPagina>
            </main>
            </div>

            <MensajesFlash />
            <EnvioFallido />
        </div>
    );
}
