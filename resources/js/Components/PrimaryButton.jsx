/** Se exporta para poder dar el mismo aspecto a un <Link>. */
export const claseBotonPrimario =
    'inline-flex items-center justify-center gap-2 rounded-lg bg-acento-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-acento-700 active:bg-acento-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50';

export default function PrimaryButton({ className = '', children, ...props }) {
    return (
        <button {...props} className={`${claseBotonPrimario} ${className}`}>
            {children}
        </button>
    );
}
