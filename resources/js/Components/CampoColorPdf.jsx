import InputError from '@/Components/InputError';
import { letraPara } from '@/lib/contraste';

/**
 * "Color de sus PDF". El color es un dato del usuario y no del diseño: llega del
 * servidor y se pasa como variable CSS. Vacío = el color por defecto.
 */
export default function CampoColorPdf({
    valor,
    onElegir,
    colores,
    emisor,
    error,
}) {
    const { sugeridos, porDefecto, clara, oscura } = colores;
    const actual = valor || porDefecto;
    const letra = letraPara(actual, clara, oscura);
    // El color por defecto se guarda vacío.
    const elegir = (color) => {
        const mayusculas = color.toUpperCase();
        onElegir(mayusculas === porDefecto.toUpperCase() ? '' : mayusculas);
    };

    return (
        <fieldset>
            <legend className="text-base font-bold text-texto-800">
                Color de sus PDF
            </legend>
            <p className="text-texto-600">
                Se usa en sus presupuestos, el PDF y el Excel.
            </p>

            <div className="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4">
                {sugeridos.map(({ nombre, color }) => {
                    const elegido = actual.toUpperCase() === color.toUpperCase();

                    return (
                        <button
                            key={color}
                            type="button"
                            aria-pressed={elegido}
                            onClick={() => elegir(color)}
                            style={{ '--muestra': color }}
                            className={`flex flex-col items-center gap-1 rounded-xl border-2 p-2 text-xs font-bold ${elegido ? 'border-texto-900 bg-primario-50' : 'border-superficie-400 bg-superficie-50'}`}
                        >
                            <span
                                aria-hidden="true"
                                className="h-10 w-full rounded-lg bg-[var(--muestra)]"
                            />
                            {elegido && '✓ '}
                            {nombre}
                        </button>
                    );
                })}
            </div>

            <label className="mt-3 flex flex-wrap items-center gap-3 font-bold">
                Otro color
                <input
                    type="color"
                    value={actual.toLowerCase()}
                    onChange={(e) => elegir(e.target.value)}
                    className="h-14 w-24 cursor-pointer rounded-lg border border-texto-400 bg-white p-1"
                />
            </label>

            {letra ? (
                <div
                    aria-label="Así se va a ver el encabezado del PDF"
                    role="img"
                    style={{ '--pdf': actual, '--pdf-letra': letra }}
                    className="mt-3 rounded-lg border border-superficie-300 bg-white p-3"
                >
                    <div className="flex flex-wrap items-center justify-between gap-2 bg-[var(--pdf)] px-3 py-3 text-[var(--pdf-letra)]">
                        <span className="min-w-0 break-words text-lg font-bold">
                            {emisor || 'Nombre de la empresa'}
                        </span>
                        <span className="text-xs">Presupuesto P-0001</span>
                    </div>
                    <p className="mt-2 border-b-2 border-[var(--pdf)] pb-1 text-xs">
                        Escuela: <strong>Escuela N° 1</strong>
                    </p>
                </div>
            ) : (
                <p role="alert" className="mt-3 font-bold text-peligro-700">
                    Con ese color el texto no se lee bien, ni en blanco ni en
                    oscuro. Elegí uno más oscuro o más claro.
                </p>
            )}

            <InputError message={error} className="mt-2" />
        </fieldset>
    );
}
