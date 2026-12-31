const tonos = {
    exito: 'border-exito-300 bg-exito-50 text-exito-800',
    alerta: 'border-alerta-300 bg-alerta-50 text-alerta-800',
    peligro: 'border-peligro-300 bg-peligro-50 text-peligro-800',
};

/** Mensaje de estado dentro de la página. */
export default function Aviso({ tipo = 'exito', className = '', children }) {
    return (
        <div
            role="status"
            className={`rounded-lg border px-4 py-3 text-sm font-medium ${tonos[tipo]} ${className}`}
        >
            {children}
        </div>
    );
}
