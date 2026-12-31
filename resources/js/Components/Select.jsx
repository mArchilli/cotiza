export default function Select({ className = '', children, ...props }) {
    return (
        <select
            {...props}
            className={`rounded-lg border border-texto-400 bg-white px-3 py-2.5 text-base text-texto-900 shadow-sm focus:border-acento-500 focus:outline-none focus:ring-2 focus:ring-acento-500 disabled:bg-superficie-200 sm:text-sm ${className}`}
        >
            {children}
        </select>
    );
}
