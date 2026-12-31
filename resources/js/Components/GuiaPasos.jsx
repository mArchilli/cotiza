const PASOS = ['Datos', 'Ítems', 'Revisar y terminar'];

/** Dónde está la persona al armar un presupuesto. Es orientación: no se toca. */
export default function GuiaPasos({ actual }) {
    return (
        <ol aria-label="Pasos del presupuesto" className="mb-4 flex gap-2">
            {PASOS.map((paso, i) => {
                const numero = i + 1;
                const aca = numero === actual;

                return (
                    <li
                        key={paso}
                        aria-current={aca ? 'step' : undefined}
                        className={`flex min-w-0 flex-1 flex-col items-center gap-1 rounded-lg border-2 px-1 py-2 text-center text-xs font-bold sm:flex-row sm:justify-center sm:gap-2 sm:text-base ${aca ? 'border-primario-700 bg-primario-700 text-white' : 'border-superficie-400 bg-superficie-50 text-texto-700'}`}
                    >
                        <span
                            className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-full ${aca ? 'bg-white text-primario-800' : 'bg-superficie-200'}`}
                        >
                            {numero}
                        </span>
                        <span className="min-w-0 max-w-full break-words">
                            {paso}
                        </span>
                    </li>
                );
            })}
        </ol>
    );
}
