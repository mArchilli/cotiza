export default function Tarjeta({ className = '', children }) {
    return (
        <div
            className={`rounded-xl border border-superficie-300 bg-superficie-50 p-5 shadow-sm sm:p-8 ${className}`}
        >
            {children}
        </div>
    );
}
