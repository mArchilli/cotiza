/** Cómo agregar Cotizá a la pantalla de inicio en iPhone y iPad. */

const Dibujo = ({ children }) => (
    <svg
        aria-hidden="true"
        className="h-12 w-12 shrink-0 text-primario-700"
        viewBox="0 0 48 48"
        fill="none"
        stroke="currentColor"
        strokeWidth="3"
        strokeLinecap="round"
        strokeLinejoin="round"
    >
        {children}
    </svg>
);

const pasos = [
    {
        texto: 'Tocá el botón Compartir (el cuadrado con la flecha hacia arriba).',
        dibujo: (
            <Dibujo>
                <path d="M16 19h-4v23h24V19h-4" />
                <path d="M24 30V6M16 13l8-8 8 8" />
            </Dibujo>
        ),
    },
    {
        texto: 'Elegí “Agregar a inicio”.',
        dibujo: (
            <Dibujo>
                <rect x="7" y="7" width="34" height="34" rx="9" />
                <path d="M24 16v16M16 24h16" />
            </Dibujo>
        ),
    },
    {
        texto: 'Tocá “Agregar”.',
        // La pantalla, con el botón de arriba a la derecha resaltado.
        dibujo: (
            <Dibujo>
                <rect x="5" y="5" width="38" height="38" rx="8" />
                <rect x="23" y="11" width="15" height="9" rx="4" fill="currentColor" />
                <path d="M12 28h24M12 35h16" />
            </Dibujo>
        ),
    },
];

export default function PasosIPhone() {
    return (
        <>
            <ol className="space-y-4">
                {pasos.map((paso, i) => (
                    <li key={paso.texto} className="flex items-center gap-3">
                        <span className="font-titulo text-2xl font-bold text-primario-800">
                            {i + 1}.
                        </span>
                        {paso.dibujo}
                        <span className="min-w-0 font-semibold">
                            {paso.texto}
                        </span>
                    </li>
                ))}
            </ol>
            <p className="mt-4 text-texto-600">
                Si no ves el botón Compartir, tocá primero los tres puntos (···).
            </p>
        </>
    );
}
