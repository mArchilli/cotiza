/** Se exporta para poder dar el mismo aspecto a un <a>. */
export const claseBotonSecundario =
    'inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg px-5 py-2.5 text-center text-base font-bold transition-colors sm:w-auto border-2 border-primario-600 bg-transparent text-primario-700 hover:bg-primario-50 active:bg-primario-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50';

export default function SecondaryButton({
    type = 'button',
    className = '',
    children,
    ...props
}) {
    return (
        <button
            {...props}
            type={type}
            className={`${claseBotonSecundario} ${className}`}
        >
            {children}
        </button>
    );
}
