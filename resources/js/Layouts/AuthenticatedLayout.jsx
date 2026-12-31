import ApplicationLogo from '@/Components/ApplicationLogo';
import { EnvioFallido, SinConexion } from '@/Components/AvisosConexion';
import Dropdown from '@/Components/Dropdown';
import MensajesFlash from '@/Components/MensajesFlash';
import MenuCompleto from '@/Components/MenuCompleto';
import ModalInstalar from '@/Components/ModalInstalar';
import NavLink from '@/Components/NavLink';
import TransicionPagina from '@/Components/TransicionPagina';
import { useInstalar } from '@/lib/instalar';
import { useLetraGrande } from '@/lib/letra';
import { Link, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';

export default function AuthenticatedLayout({ header, children }) {
    const user = usePage().props.auth.user;
    const esSuperadmin = user.rol === 'superadmin';

    const [menuAbierto, setMenuAbierto] = useState(false);
    const cerrarMenu = useCallback(() => setMenuAbierto(false), []);
    const barra = useRef(null);
    const [grande, cambiarLetra] = useLetraGrande();
    const textoLetra = grande ? 'Letra normal' : 'Letra más grande';
    const { instalada } = useInstalar();
    const [ayudaInstalar, setAyudaInstalar] = useState(false);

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

    // El alto de la barra fija, para que no tape lo que se enfoca (app.css).
    useEffect(() => {
        const raiz = document.documentElement;
        const medir = new ResizeObserver(() =>
            raiz.style.setProperty(
                '--alto-barra',
                `${barra.current.offsetHeight}px`,
            ),
        );
        medir.observe(barra.current);

        return () => {
            medir.disconnect();
            raiz.style.removeProperty('--alto-barra');
        };
    }, []);

    return (
        <div className="min-h-screen bg-fondo-50 print:min-h-0 print:bg-transparent">
            {/* Fija y de color sólido, hasta detrás de la hora: sin transparencias
                ni sombras, para que Safari no muestre lo de atrás borroso. */}
            <nav
                ref={barra}
                data-barra
                className="sticky top-0 z-30 bg-primario-800 pt-[env(safe-area-inset-top)] text-white print:hidden"
            >
                <div className="margen-seguro mx-auto flex min-h-16 max-w-7xl flex-wrap items-center justify-between gap-2 py-2">
                    <Link
                        href={route('dashboard')}
                        className="inline-flex min-h-12 items-center rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                    >
                        <ApplicationLogo className="h-7 w-auto sm:h-8" />
                    </Link>

                    <div className="ms-auto flex flex-wrap items-center justify-end gap-1 sm:gap-2">
                        {/* Contorno y no relleno: la acción principal es la de cada pantalla. */}
                        <Link
                            href={route('presupuestos.create')}
                            aria-label="Nuevo presupuesto"
                            className="inline-flex min-h-12 items-center rounded-lg border-2 border-primario-100 px-2.5 text-base font-bold text-white transition-colors hover:bg-primario-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                        >
                            + Nuevo
                            <span className="hidden sm:inline">
                                &nbsp;presupuesto
                            </span>
                        </Link>

                        <div className="hidden lg:block">
                            <Dropdown>
                                <Dropdown.Trigger className="inline-flex min-h-12 max-w-xs items-center gap-2 rounded-lg px-3 py-2 text-base font-bold text-white transition-colors hover:bg-primario-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500">
                                    <span className="truncate">{user.name}</span>
                                    <svg
                                        aria-hidden="true"
                                        className="h-5 w-5 shrink-0"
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
                                    <Dropdown.Boton onClick={cambiarLetra}>
                                        {textoLetra}
                                    </Dropdown.Boton>
                                    {!instalada && (
                                        <Dropdown.Boton
                                            onClick={() =>
                                                setAyudaInstalar(true)
                                            }
                                        >
                                            Instalar Cotizá
                                        </Dropdown.Boton>
                                    )}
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
                            onClick={() => setMenuAbierto(true)}
                            aria-haspopup="dialog"
                            aria-expanded={menuAbierto}
                            className="inline-flex min-h-12 items-center gap-1.5 rounded-lg px-2 text-base font-bold text-white hover:bg-primario-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500 sm:gap-2 sm:px-3 lg:hidden"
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
                                <path d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            Menú
                        </button>
                    </div>
                </div>

                {/* En renglón aparte y con salto de línea: entran siempre, con cualquier letra. */}
                <div className="margen-seguro mx-auto hidden max-w-7xl flex-wrap gap-1 pb-2 lg:flex">
                    {links.map((link) => (
                        <NavLink
                            key={link.ruta}
                            href={route(link.ruta)}
                            active={esActual(link)}
                        >
                            {link.nombre}
                        </NavLink>
                    ))}
                </div>

                {/* Dentro de la barra: queda fijo debajo y entra en --alto-barra. */}
                <SinConexion />
            </nav>

            <MenuCompleto
                abierto={menuAbierto}
                onCerrar={cerrarMenu}
                links={links.map((link) => ({
                    ...link,
                    actual: esActual(link),
                }))}
                grande={grande}
                onLetra={cambiarLetra}
                onInstalar={
                    instalada
                        ? null
                        : () => {
                              cerrarMenu();
                              setAyudaInstalar(true);
                          }
                }
            />

            <TransicionPagina>
                {header && (
                    <header className="margen-seguro mx-auto max-w-7xl pt-8 print:hidden">
                        {header}
                    </header>
                )}

                <main className="margen-seguro mx-auto max-w-7xl py-6 print:max-w-none print:p-0">
                    {children}
                </main>
            </TransicionPagina>

            <MensajesFlash />
            <EnvioFallido />

            <ModalInstalar
                show={ayudaInstalar}
                onClose={() => setAyudaInstalar(false)}
            />
        </div>
    );
}
