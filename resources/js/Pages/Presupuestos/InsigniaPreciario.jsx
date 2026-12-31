const tonos = {
    obra: 'bg-primario-100 text-primario-800',
    'fondo-compensador': 'bg-acento-100 text-acento-800',
};

/** Un color por preciario; los que se agreguen después salen neutros. */
export default function InsigniaPreciario({ slug, nombre }) {
    return (
        <span
            className={`inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-bold ${tonos[slug] ?? 'bg-superficie-200 text-texto-700'}`}
        >
            {nombre}
        </span>
    );
}
