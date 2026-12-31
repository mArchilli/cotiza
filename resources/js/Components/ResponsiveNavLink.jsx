import { Link } from '@inertiajs/react';

/** Link del menú móvil (fondo primario). */
export default function ResponsiveNavLink({
    active = false,
    className = '',
    children,
    ...props
}) {
    return (
        <Link
            {...props}
            aria-current={active ? 'page' : undefined}
            className={`flex w-full items-center min-h-12 rounded-lg px-3 py-2.5 text-base font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-acento-500 ${
                active
                    ? 'bg-primario-900 text-white'
                    : 'text-primario-100 hover:bg-primario-700 hover:text-white'
            } ${className}`}
        >
            {children}
        </Link>
    );
}
