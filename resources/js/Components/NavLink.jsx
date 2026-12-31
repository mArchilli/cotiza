import { Link } from '@inertiajs/react';

/** Pensado para la barra superior (fondo primario). */
export default function NavLink({
    active = false,
    className = '',
    children,
    ...props
}) {
    return (
        <Link
            {...props}
            aria-current={active ? 'page' : undefined}
            className={`inline-flex min-h-12 items-center rounded-lg px-3 py-2 text-base font-bold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500 ${
                active
                    ? 'bg-primario-900 text-white'
                    : 'text-primario-100 hover:bg-primario-700 hover:text-white'
            } ${className}`}
        >
            {children}
        </Link>
    );
}
