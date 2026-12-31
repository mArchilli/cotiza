export default function AreaTexto({ className = '', ...props }) {
    return (
        <textarea
            rows={4}
            {...props}
            className={`rounded-lg border border-texto-400 bg-white px-3 py-2.5 text-base text-texto-900 shadow-sm focus:border-acento-500 focus:outline-none focus:ring-2 focus:ring-acento-500 sm:text-sm ${className}`}
        />
    );
}
