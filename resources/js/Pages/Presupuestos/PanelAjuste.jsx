import CampoNumero from '@/Components/CampoNumero';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import SecondaryButton from '@/Components/SecondaryButton';
import SeccionPlegable from '@/Components/SeccionPlegable';
import { esSinRed } from '@/lib/conexion';
import { formatCantidad, formatPesos, normalizarNumero, parseNumeroAR } from '@/lib/formato';
import { router } from '@inertiajs/react';
import axios from 'axios';
import { useEffect, useState } from 'react';

const TIPOS = [
    ['porcentaje', 'Por porcentaje'],
    ['monto', 'Por un monto en pesos'],
];
const SENTIDOS = [
    ['subir', 'Subir'],
    ['bajar', 'Bajar'],
];

export function Opciones({
    nombre,
    opciones,
    valor,
    onElegir,
    columnas = 'sm:grid-cols-2',
}) {
    return (
        <div role="group" aria-label={nombre} className={`grid gap-3 ${columnas}`}>
            {opciones.map(([id, texto]) => (
                <button
                    key={id}
                    type="button"
                    aria-pressed={valor === id}
                    onClick={() => onElegir(id)}
                    className={`rounded-xl border-2 px-4 py-3 text-lg font-bold ${valor === id ? 'border-primario-700 bg-primario-700 text-white' : 'border-primario-600 bg-superficie-50 text-primario-800 hover:bg-primario-50'}`}
                >
                    {valor === id && <span aria-hidden="true">✓ </span>}
                    {texto}
                </button>
            ))}
        </div>
    );
}

/**
 * "Total subido 20 %" o "Total bajado $ 5.000,00". Con honorarios, lo que se
 * movió es el total de obra.
 */
export function textoAjuste({ tipo, valor }, conHonorarios = false) {
    const bajo = Number(valor) < 0;
    const cuanto = Math.abs(Number(valor));

    return `${conHonorarios ? 'Total de obra' : 'Total'} ${bajo ? 'bajado' : 'subido'} ${tipo === 'porcentaje' ? `${formatCantidad(cuanto)} %` : formatPesos(cuanto)}`;
}

export default function PanelAjuste({ id, total, ajuste, conHonorarios }) {
    const [tipo, setTipo] = useState(ajuste?.tipo ?? 'porcentaje');
    const [sentido, setSentido] = useState(
        Number(ajuste?.valor) < 0 ? 'bajar' : 'subir',
    );
    const [valor, setValor] = useState('');
    // { pedido, nuevo } o { pedido, error }: la cuenta la hace el servidor.
    const [prueba, setPrueba] = useState(null);
    const [error, setError] = useState(null);
    const [enviando, setEnviando] = useState(false);

    const pedido = `${tipo}|${sentido}|${valor}|${total}`;
    const vigente = prueba?.pedido === pedido ? prueba : null;

    useEffect(() => {
        setError(null);
        // Mientras no sea un número, no se consulta.
        if (parseNumeroAR(valor) === null) return;

        const control = new AbortController();
        const espera = setTimeout(() => {
            axios
                .get(route('presupuestos.ajuste.probar', id), {
                    params: { tipo, sentido, valor: normalizarNumero(valor) },
                    signal: control.signal,
                })
                .then(({ data }) => setPrueba({ pedido, nuevo: data.nuevo }))
                .catch((e) => {
                    if (axios.isCancel(e)) return;

                    setPrueba({
                        pedido,
                        error: esSinRed(e)
                            ? 'No se pudo hacer la cuenta porque no hay internet. Revisá la conexión.'
                            : (Object.values(e.response?.data?.errors ?? {})[0]?.[0] ??
                              e.response?.data?.message ??
                              'No pudimos hacer la cuenta. Probá de nuevo.'),
                    });
                });
        }, 300);

        return () => {
            clearTimeout(espera);
            control.abort();
        };
    }, [pedido]);

    const opciones = {
        preserveScroll: true,
        preserveState: true,
        onStart: () => setEnviando(true),
        onFinish: () => setEnviando(false),
        onSuccess: () => setValor(''),
        onError: (errores) => setError(Object.values(errores)[0]),
    };

    const aplicar = (e) => {
        e.preventDefault();

        if (valor.trim() === '') {
            setError('Escribí cuánto querés subir o bajar.');
            return;
        }

        router.post(
            route('presupuestos.ajuste.aplicar', id),
            { tipo, sentido, valor: normalizarNumero(valor) },
            opciones,
        );
    };

    const mensaje = error ?? vigente?.error;

    return (
        <SeccionPlegable titulo="¿Querés subir o bajar el total?">
            <form onSubmit={aplicar} className="space-y-4">
                {ajuste && (
                    <p>
                        <strong>{textoAjuste(ajuste, conHonorarios)}.</strong>{' '}
                        Sin ese cambio el
                        total es {formatPesos(ajuste.sinAjuste)}. Si aplicás
                        otro, reemplaza a este.
                    </p>
                )}

                {conHonorarios && (
                    <p>
                        El cambio se hace sobre el total de obra. Los honorarios
                        se calculan después.
                    </p>
                )}

                <Opciones
                    nombre="Cómo cambiarlo"
                    opciones={TIPOS}
                    valor={tipo}
                    // Un porcentaje y un monto no admiten los mismos decimales.
                    onElegir={(elegido) => {
                        setTipo(elegido);
                        setValor('');
                    }}
                />
                <Opciones
                    nombre="Subir o bajar"
                    opciones={SENTIDOS}
                    valor={sentido}
                    onElegir={setSentido}
                />

                <div className="sm:max-w-xs">
                    <InputLabel
                        htmlFor="ajuste"
                        value={
                            tipo === 'porcentaje'
                                ? `¿Qué porcentaje querés ${sentido}?`
                                : `¿Cuántos pesos querés ${sentido}?`
                        }
                    />
                    <CampoNumero
                            id="ajuste"
                            // Un porcentaje admite 4 decimales; un monto en pesos, 2.
                            decimales={tipo === 'monto' ? 2 : 4}
                            value={valor}
                            onChange={setValor}
                        aria-describedby="ajuste-error"
                        className="mt-1 block w-full"
                    />
                </div>

                <InputError id="ajuste-error" message={mensaje} />

                <dl aria-live="polite" className="rounded-lg bg-superficie-200 px-4 py-3">
                    <dt>Total ahora</dt>
                    <dd className="break-words text-lg font-bold tabular-nums sm:text-xl">
                        {formatPesos(total)}
                    </dd>
                    <dt className="mt-2">Así quedaría</dt>
                    <dd className="break-words text-xl font-bold tabular-nums text-acento-700 sm:text-2xl">
                        {vigente?.nuevo ? formatPesos(vigente.nuevo) : '—'}
                    </dd>
                </dl>

                <div className="flex flex-col gap-3 sm:flex-row">
                    <SecondaryButton type="submit" disabled={enviando}>
                        Aplicar
                    </SecondaryButton>
                    {ajuste && (
                        <SecondaryButton
                            disabled={enviando}
                            onClick={() =>
                                router.delete(
                                    route('presupuestos.ajuste.quitar', id),
                                    opciones,
                                )
                            }
                        >
                            Quitar ajuste
                        </SecondaryButton>
                    )}
                </div>
            </form>
        </SeccionPlegable>
    );
}
