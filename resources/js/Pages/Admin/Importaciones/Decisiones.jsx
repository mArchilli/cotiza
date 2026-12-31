import Checkbox from '@/Components/Checkbox';
import Importe from '@/Components/Importe';
import Insignia from '@/Components/Insignia';
import Select from '@/Components/Select';

/** Controles para resolver conflictos, repetidos y cambios de texto. */

function Opcion({ nombre, valor, actual, onElegir, children }) {
    return (
        <label className="flex cursor-pointer items-start gap-2 py-1 text-sm">
            <input
                type="radio"
                name={nombre}
                value={valor}
                checked={actual === valor}
                onChange={() => onElegir(valor)}
                className="mt-1 h-4 w-4 shrink-0 accent-acento-600"
            />
            <span>{children}</span>
        </label>
    );
}

export function Conflicto({ conflicto, decision, onElegir }) {
    const nombre = `conflicto-${conflicto.fila}`;
    const opcion = { nombre, actual: decision, onElegir };

    return (
        <fieldset>
            <legend className="flex flex-wrap items-center gap-2 font-semibold">
                Conflicto en {conflicto.codigo}
                <span className="text-sm font-medium text-texto-600">
                    fila {conflicto.fila}
                </span>
                <Insignia tono={conflicto.resuelto ? 'exito' : 'peligro'}>
                    {conflicto.resuelto ? 'Decidido' : 'Sin decidir'}
                </Insignia>
            </legend>

            <dl className="mt-2 grid gap-2 text-sm sm:grid-cols-2">
                <div className="rounded-lg bg-superficie-100 p-3">
                    <dt className="text-texto-600">En el catálogo</dt>
                    <dd className="break-words font-medium">
                        {conflicto.designacionCatalogo}
                    </dd>
                </div>
                <div className="rounded-lg bg-superficie-100 p-3">
                    <dt className="text-texto-600">En el archivo</dt>
                    <dd className="break-words font-medium">
                        {conflicto.designacionArchivo}
                    </dd>
                </div>
            </dl>

            <div className="mt-2">
                {conflicto.sugerido && (
                    <Opcion {...opcion} valor="sugerido">
                        Usar el código sugerido{' '}
                        <strong>{conflicto.sugerido}</strong> (tiene ese mismo
                        texto)
                    </Opcion>
                )}
                <Opcion {...opcion} valor="actualizar">
                    Actualizar el texto del catálogo y cargar el precio en{' '}
                    {conflicto.codigo}
                </Opcion>
                <Opcion {...opcion} valor="mantener">
                    Mantener el texto del catálogo y cargar el precio en{' '}
                    {conflicto.codigo}
                </Opcion>
                <Opcion {...opcion} valor="omitir">
                    Omitir esta fila
                </Opcion>
            </div>
        </fieldset>
    );
}

export function Repetido({ grupo, decision, onCambiar }) {
    const elegida = decision?.fila;

    const elegir = (fila) => onCambiar({ fila, otras: {} });

    const accion = (fila, valor) => {
        const otras = { ...decision.otras };

        if (valor) {
            otras[fila] = valor;
        } else {
            delete otras[fila];
        }

        onCambiar({ fila: elegida, otras });
    };

    return (
        <fieldset>
            <legend className="flex flex-wrap items-center gap-2 font-semibold">
                Código {grupo.codigo} repetido
                <Insignia tono={grupo.resuelto ? 'exito' : 'peligro'}>
                    {grupo.resuelto ? 'Decidido' : 'Sin decidir'}
                </Insignia>
            </legend>
            <p className="mt-1 text-sm text-texto-600">
                Elegí qué fila se queda con el código y qué hacer con las demás.
            </p>

            <ul className="mt-2 space-y-2">
                {grupo.filas.map((fila) => (
                    <li
                        key={fila.fila}
                        className="rounded-lg bg-superficie-100 p-3 text-sm"
                    >
                        <div className="flex items-start justify-between gap-3">
                            <label className="flex cursor-pointer items-start gap-2">
                                <input
                                    type="radio"
                                    name={`repetido-${grupo.codigo}`}
                                    checked={elegida === fila.fila}
                                    onChange={() => elegir(fila.fila)}
                                    className="mt-1 h-4 w-4 shrink-0 accent-acento-600"
                                />
                                <span className="break-words font-medium">
                                    Fila {fila.fila}: {fila.designacion}
                                </span>
                            </label>
                            {fila.precio !== null && (
                                <Importe valor={fila.precio} />
                            )}
                        </div>

                        {elegida !== undefined && elegida !== fila.fila && (
                            <Select
                                aria-label={`Qué hacer con la fila ${fila.fila}`}
                                value={decision.otras?.[fila.fila] ?? ''}
                                onChange={(e) =>
                                    accion(fila.fila, e.target.value)
                                }
                                className="mt-2 block w-full"
                            >
                                <option value="">Elegí qué hacer…</option>
                                {fila.sugerido && (
                                    <option value="sugerido">
                                        Asignarle el código {fila.sugerido}
                                    </option>
                                )}
                                <option value="omitir">Omitirla</option>
                            </Select>
                        )}
                    </li>
                ))}
            </ul>
        </fieldset>
    );
}

export function CasillaActualizar({ marcada, onCambiar }) {
    return (
        <label className="mt-2 flex w-fit cursor-pointer items-center gap-2 text-sm font-semibold">
            <Checkbox
                checked={marcada}
                onChange={(e) => onCambiar(e.target.checked)}
            />
            Actualizar catálogo
        </label>
    );
}
