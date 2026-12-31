/** Se exporta para poder dar el mismo aspecto a un <Link>. */
export const claseBotonPrimario =
    'inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg px-5 py-2.5 text-center text-base font-bold transition-colors sm:w-auto bg-acento-600 text-white shadow-sm hover:bg-acento-700 active:bg-acento-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50';

export default function PrimaryButton({ className = '', children, ...props }) {
    return (
        <button {...props} className={`${claseBotonPrimario} ${className}`}>
            {children}
        </button>
    );
}
