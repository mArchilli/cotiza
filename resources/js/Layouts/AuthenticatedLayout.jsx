import ApplicationLogo from '@/Components/ApplicationLogo';
import Dropdown from '@/Components/Dropdown';
import MensajesFlash from '@/Components/MensajesFlash';
import NavLink from '@/Components/NavLink';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink';
import TransicionPagina from '@/Components/TransicionPagina';
import { Link, usePage } from '@inertiajs/react';
import { AnimatePresence, motion, useReducedMotion } from 'framer-motion';
import { useState } from 'react';

export default function AuthenticatedLayout({ header, children }) {
    const user = usePage().props.auth.user;
    const esSuperadmin = user.rol === 'superadmin';

    const [menuAbierto, setMenuAbierto] = useState(false);
    // MotionConfig no frena las animaciones de altura: se resuelve acá.
    const sinAnimaciones = useReducedMotion();

    const links = [
        { nombre: 'Inicio', ruta: 'dashboard' },
        {
            nombre: 'Mis presupuestos',
            ruta: 'presupuestos.index',
            tambien: 'presupuestos.*',
        },
        ...(esSuperadmin
            ? [
                  {
                      nombre: 'Preciarios',
                      ruta: 'admin.preciarios',
                      // Las pantallas de carga también cuentan como esta sección.
                      tambien: 'admin.importaciones.*',
                  },
                  {
                      nombre: 'Contratistas',
                      ruta: 'admin.contratistas',
                      tambien: 'admin.contratistas.*',
                  },
                  { nombre: 'Panel de administración', ruta: 'admin.panel' },
              ]
            : []),
    ];

    const esActual = ({ ruta, tambien }) =>
        route().current(ruta) || (!!tambien && route().current(tambien));

    return (
        <div className="min-h-screen bg-fondo-50">
            <nav className="bg-primario-800 text-white">
                <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <div className="flex items-center gap-4 xl:gap-8">
                        <Link
                            href={route('dashboard')}
                            className="rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                        >
                            <ApplicationLogo className="h-8 w-auto" />
                        </Link>

                        <div className="hidden items-center gap-1 lg:flex">
                            {links.map((link) => (
                                <NavLink
                                    key={link.ruta}
                                    href={route(link.ruta)}
                                    active={esActual(link)}
                                    className="whitespace-nowrap lg:px-2 xl:px-3"
                                >
                                    {link.nombre}
                                </NavLink>
                            ))}
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <Link
                            href={route('presupuestos.create')}
                            aria-label="Nuevo presupuesto"
                            className="whitespace-nowrap rounded-lg bg-acento-600 px-3 py-2 text-sm font-semibold text-white transition-colors hover:bg-acento-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500 focus-visible:ring-offset-2 focus-visible:ring-offset-primario-800"
                        >
                            + Nuevo
                            <span className="hidden sm:inline lg:hidden xl:inline">
                                {' '}
                                presupuesto
                            </span>
                        </Link>

                        <div className="hidden lg:block">
                        <Dropdown>
                            <Dropdown.Trigger className="inline-flex max-w-32 items-center gap-2 rounded-lg xl:max-w-xs px-3 py-2 text-sm font-semibold text-primario-100 transition-colors hover:bg-primario-700 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500">
                                <span className="truncate">{user.name}</span>
                                <svg
                                    aria-hidden="true"
                                    className="h-4 w-4 shrink-0"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                >
                                    <path
                                        fillRule="evenodd"
                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                        clipRule="evenodd"
                                    />
                                </svg>
                            </Dropdown.Trigger>

                            <Dropdown.Content>
                                <Dropdown.Link href={route('profile.edit')}>
                                    Mi perfil
                                </Dropdown.Link>
                                <Dropdown.Link
                                    href={route('logout')}
                                    method="post"
                                    as="button"
                                >
                                    Cerrar sesión
                                </Dropdown.Link>
                            </Dropdown.Content>
                        </Dropdown>
                        </div>

                    <button
                        type="button"
                        onClick={() => setMenuAbierto((abierto) => !abierto)}
                        aria-expanded={menuAbierto}
                        aria-controls="menu-movil"
                        aria-label={menuAbierto ? 'Cerrar menú' : 'Abrir menú'}
                        className="-me-2 rounded-lg p-2 text-primario-100 hover:bg-primario-700 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500 lg:hidden"
                    >
                        <svg
                            aria-hidden="true"
                            className="h-6 w-6"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            fill="none"
                            viewBox="0 0 24 24"
                        >
                            <path
                                d={
                                    menuAbierto
                                        ? 'M6 18L18 6M6 6l12 12'
                                        : 'M4 6h16M4 12h16M4 18h16'
                                }
                            />
                        </svg>
                    </button>
                    </div>
                </div>

                <AnimatePresence initial={false}>
                    {menuAbierto && (
                        <motion.div
                            id="menu-movil"
                            initial={{ height: 0, opacity: 0 }}
                            animate={{ height: 'auto', opacity: 1 }}
                            exit={{ height: 0, opacity: 0 }}
                            transition={{
                                duration: sinAnimaciones ? 0 : 0.2,
                                ease: 'easeOut',
                            }}
                            className="overflow-hidden lg:hidden"
                        >
                            <div className="space-y-1 px-4 pb-3 pt-1">
                                {links.map((link) => (
                                    <ResponsiveNavLink
                                        key={link.ruta}
                                        href={route(link.ruta)}
                                        active={esActual(link)}
                                    >
                                        {link.nombre}
                                    </ResponsiveNavLink>
                                ))}
                            </div>

                            <div className="border-t border-primario-600 px-4 py-3">
                                <div className="break-words px-3 pb-2">
                                    <p className="font-semibold text-white">
                                        {user.name}
                                    </p>
                                    <p className="text-sm text-primario-200">
                                        {user.email}
                                    </p>
                                </div>

                                <div className="space-y-1">
                                    <ResponsiveNavLink
                                        href={route('profile.edit')}
                                        active={route().current('profile.edit')}
                                    >
                                        Mi perfil
                                    </ResponsiveNavLink>
                                    <ResponsiveNavLink
                                        method="post"
                                        href={route('logout')}
                                        as="button"
                                    >
                                        Cerrar sesión
                                    </ResponsiveNavLink>
                                </div>
                            </div>
                        </motion.div>
                    )}
                </AnimatePresence>
            </nav>

            <TransicionPagina>
                {header && (
                    <header className="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8">
                        {header}
                    </header>
                )}

                <main className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    {children}
                </main>
            </TransicionPagina>

            <MensajesFlash />
        </div>
    );
}
