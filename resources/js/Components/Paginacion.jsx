import { Link } from '@inertiajs/react';

const clase =
    'inline-flex min-h-12 items-center rounded-lg border-2 border-texto-400 px-4 py-2 text-base font-bold focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500';

/** Anterior y siguiente para un paginador de Laravel. */
export default function Paginacion({ pagina }) {
    if (pagina.last_page <= 1) return null;

    const boton = (url, texto) =>
        url ? (
            <Link
                href={url}
                preserveState
                className={`${clase} hover:bg-superficie-200`}
            >
                {texto}
            </Link>
        ) : (
            <span aria-disabled="true" className={`${clase} opacity-40`}>
                {texto}
            </span>
        );

    return (
        <nav
            aria-label="Paginación"
            className="mt-4 flex flex-wrap items-center justify-between gap-3"
        >
            {boton(pagina.prev_page_url, 'Anterior')}
            <span className="text-sm text-texto-600">
                Página {pagina.current_page} de {pagina.last_page}
            </span>
            {boton(pagina.next_page_url, 'Siguiente')}
        </nav>
    );
}
