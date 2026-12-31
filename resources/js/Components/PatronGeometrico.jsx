/** Trama decorativa (una planta de obra muy abstracta) para fondos primarios. */
export default function PatronGeometrico() {
    return (
        <svg
            aria-hidden="true"
            className="pointer-events-none absolute inset-0 h-full w-full text-primario-200 opacity-10"
        >
            <defs>
                <pattern
                    id="patron-obra"
                    width="96"
                    height="96"
                    patternUnits="userSpaceOnUse"
                >
                    <path
                        d="M0 0h96M0 0v96M48 0v48H0M48 48h48M72 48v48M48 48a48 48 0 0 0 48-48"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="1.5"
                    />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#patron-obra)" />
        </svg>
    );
}
