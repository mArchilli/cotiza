const tonos = {
    exito: 'bg-exito-100 text-exito-800',
    alerta: 'bg-alerta-100 text-alerta-800',
    peligro: 'bg-peligro-100 text-peligro-800',
    neutro: 'bg-superficie-200 text-texto-700',
};

export default function Insignia({ tono = 'neutro', children }) {
    return (
        <span
            className={`inline-block rounded-full px-2.5 py-0.5 text-xs font-bold ${tonos[tono]}`}
        >
            {children}
        </span>
    );
}
