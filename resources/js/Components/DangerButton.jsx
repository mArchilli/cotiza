export default function DangerButton({ className = '', children, ...props }) {
    return (
        <button
            {...props}
            className={`inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg px-5 py-2.5 text-center text-base font-bold transition-colors sm:w-auto bg-peligro-600 text-white shadow-sm hover:bg-peligro-700 active:bg-peligro-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 ${className}`}
        >
            {children}
        </button>
    );
}
