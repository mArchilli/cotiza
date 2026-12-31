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
            className={`inline-flex items-center justify-center gap-2 rounded-lg border border-primario-600 bg-transparent px-5 py-2.5 text-sm font-semibold text-primario-700 transition-colors hover:bg-primario-50 active:bg-primario-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 ${className}`}
        >
            {children}
        </button>
    );
}
