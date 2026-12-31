import { Dialog, DialogPanel } from '@headlessui/react';
import { Link, usePage } from '@inertiajs/react';
import { AnimatePresence, motion, useReducedMotion } from 'framer-motion';
import { useEffect } from 'react';

const base =
    'flex min-h-14 w-full items-center justify-center gap-2 rounded-xl px-4 py-2 text-center text-2xl font-bold focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500';

const claseLink = (actual) =>
    `${base} ${actual ? 'text-acento-300 underline underline-offset-8' : 'text-white hover:bg-primario-800'}`;

/**
 * Menú de celular y tablet: ocupa toda la pantalla. Headless UI pone
 * role="dialog" y aria-modal, encierra el foco, cierra con Esc y frena el
 * scroll de la página de atrás.
 */
export default function MenuCompleto({
    abierto,
    onCerrar,
    links,
    grande,
    onLetra,
    onInstalar,
}) {
    const user = usePage().props.auth.user;
    const sinAnimaciones = useReducedMotion();

    // Si la pantalla pasa a ser de escritorio, queda la barra horizontal.
    useEffect(() => {
        const escritorio = window.matchMedia('(min-width: 1024px)');
        const cambio = () => escritorio.matches && onCerrar();
        escritorio.addEventListener('change', cambio);

        return () => escritorio.removeEventListener('change', cambio);
    }, [onCerrar]);

    const lista = {
        visible: {
            transition: { staggerChildren: sinAnimaciones ? 0 : 0.03 },
        },
    };
    const renglon = {
        oculto: { opacity: 0, y: sinAnimaciones ? 0 : 10 },
        visible: {
            opacity: 1,
            y: 0,
            transition: { duration: sinAnimaciones ? 0 : 0.18 },
        },
    };

    // Al tocar un link se cierra, también si es el de la página actual.
    const opcion = (clave, contenido) => (
        <motion.li key={clave} variants={renglon}>
            {contenido}
        </motion.li>
    );
    const link = (href, nombre, actual, clase = claseLink(actual)) => (
        <Link
            href={href}
            onClick={onCerrar}
            aria-current={actual ? 'page' : undefined}
            className={clase}
        >
            {nombre}
        </Link>
    );

    const [inicio, presupuestos, ...administracion] = links;
    const nuevo = route().current('presupuestos.create');

    return (
        <AnimatePresence>
            {abierto && (
                <Dialog
                    static
                    open
                    onClose={onCerrar}
                    aria-label="Menú"
                    className="relative z-50 print:hidden"
                >
                    <motion.div
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={{ opacity: 0 }}
                        transition={{ duration: sinAnimaciones ? 0 : 0.18 }}
                        className="fixed inset-0 bg-primario-950 text-white"
                    >
                        <DialogPanel className="flex h-full flex-col pl-[env(safe-area-inset-left)] pr-[env(safe-area-inset-right)] pt-[env(safe-area-inset-top)]">
                            <div className="flex shrink-0 justify-end px-4 pt-3">
                                <button
                                    type="button"
                                    onClick={onCerrar}
                                    className="flex h-20 w-20 flex-col items-center justify-center rounded-full border-2 border-primario-100 text-xs font-bold hover:bg-primario-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                                >
                                    <svg
                                        aria-hidden="true"
                                        className="h-7 w-7"
                                        stroke="currentColor"
                                        strokeWidth="2.5"
                                        strokeLinecap="round"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                    >
                                        <path d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                    Cerrar
                                </button>
                            </div>

                            <nav className="flex-1 overflow-y-auto overscroll-contain px-5 pb-[calc(env(safe-area-inset-bottom)+2rem)]">
                                <motion.ul
                                    variants={lista}
                                    initial="oculto"
                                    animate="visible"
                                    className="mx-auto flex max-w-md flex-col gap-3 pt-2"
                                >
                                    {[inicio, presupuestos].map((l) =>
                                        opcion(
                                            l.ruta,
                                            link(route(l.ruta), l.nombre, l.actual && !nuevo),
                                        ),
                                    )}
                                    {opcion(
                                        'nuevo',
                                        link(
                                            route('presupuestos.create'),
                                            'Nuevo presupuesto',
                                            nuevo,
                                            `${base} bg-acento-600 text-white hover:bg-acento-700 ${nuevo ? 'underline underline-offset-8' : ''}`,
                                        ),
                                    )}
                                    {administracion.map((l) =>
                                        opcion(
                                            l.ruta,
                                            link(route(l.ruta), l.nombre, l.actual),
                                        ),
                                    )}

                                    <li
                                        role="separator"
                                        className="mx-auto my-2 h-0.5 w-24 shrink-0 bg-primario-600"
                                    />

                                    {opcion(
                                        'perfil',
                                        link(
                                            route('profile.edit'),
                                            'Mi perfil',
                                            route().current('profile.edit'),
                                        ),
                                    )}
                                    {opcion(
                                        'letra',
                                        <button
                                            type="button"
                                            onClick={onLetra}
                                            aria-pressed={grande}
                                            className={`${claseLink(false)} flex-col !gap-0`}
                                        >
                                            Letra más grande
                                            <span className="text-base text-primario-100">
                                                {grande
                                                    ? '✓ Activada'
                                                    : 'Desactivada'}
                                            </span>
                                        </button>,
                                    )}
                                    {onInstalar &&
                                        opcion(
                                            'instalar',
                                            <button
                                                type="button"
                                                onClick={onInstalar}
                                                className={claseLink(false)}
                                            >
                                                Instalar Cotizá
                                            </button>,
                                        )}
                                    {opcion(
                                        'salir',
                                        <Link
                                            href={route('logout')}
                                            method="post"
                                            as="button"
                                            className={claseLink(false)}
                                        >
                                            Cerrar sesión
                                        </Link>,
                                    )}
                                </motion.ul>
                                <p className="mt-6 break-words text-center text-primario-100">
                                    {user.name}
                                    <br />
                                    {user.email}
                                </p>
                            </nav>
                        </DialogPanel>
                    </motion.div>
                </Dialog>
            )}
        </AnimatePresence>
    );
}
