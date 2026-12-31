/**
 * Logotipo de Cotizá: una hoja de presupuesto con su línea de total y la
 * palabra dibujada en trazos (no depende de que cargue la tipografía).
 * Toma el color del texto que lo contiene (currentColor).
 */
export default function ApplicationLogo(props) {
    return (
        <svg
            {...props}
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 186 44"
            fill="none"
            stroke="currentColor"
            strokeWidth="5"
            strokeLinecap="round"
            strokeLinejoin="round"
            role="img"
            aria-label="Cotizá"
        >
            {/* Marca */}
            <rect x="3" y="6" width="30" height="34" rx="7" strokeWidth="3.5" />
            <path d="M11 15h14M11 22h9" strokeWidth="3.5" />
            <path d="M11 31h14" />

            {/* C o t i z á */}
            <path d="M75.6 12.4a15 15 0 1 0 0 21.2" />
            <circle cx="93" cy="28" r="10" />
            <path d="M112 10v22q0 6 7 6M107 18h13" />
            <path d="M128 18v20" />
            <circle cx="128" cy="9" r="3" fill="currentColor" stroke="none" />
            <path d="M137 18h16l-16 20h16" />
            <circle cx="171" cy="28" r="10" />
            <path d="M181 18v20M170 10l7-6" />
        </svg>
    );
}
