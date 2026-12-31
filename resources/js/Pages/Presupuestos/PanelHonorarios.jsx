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
import { Opciones } from './PanelAjuste';

const TIPOS = [
    ['no', 'No incluir'],
    ['porcentaje', 'Porcentaje'],
    ['monto', 'Monto fijo'],
];

export default function PanelHonorarios({ id, totalObra, total, honorarios }) {
    const [tipo, setTipo] = useState(honorarios?.tipo ?? 'no');
    const [valor, setValor] = useState('');
    // { pedido, total } o { pedido, error }: la cuenta la hace el servidor.
    const [prueba, setPrueba] = useState(null);
    const [error, setError] = useState(null);
    const [enviando, setEnviando] = useState(false);

    const pedido = `${tipo}|${valor}|${totalObra}`;
    const vigente = prueba?.pedido === pedido ? prueba : null;
    const nuevo = tipo === 'no' ? totalObra : vigente?.total;

    useEffect(() => {
        setError(null);
        // Mientras no sea un número, no se consulta.
        if (tipo === 'no' || parseNumeroAR(valor) === null)
            return;

        const control = new AbortController();
        const espera = setTimeout(() => {
            axios
                .get(route('presupuestos.honorarios.probar', id), {
                    params: { tipo, valor: normalizarNumero(valor) },
                    signal: control.signal,
                })
                .then(({ data }) => setPrueba({ pedido, total: data.total }))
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

    const quitar = () =>
        router.delete(route('presupuestos.honorarios.quitar', id), {
            ...opciones,
            onSuccess: () => {
                setValor('');
                setTipo('no');
            },
        });

    const aplicar = (e) => {
        e.preventDefault();

        if (tipo === 'no') {
            if (honorarios) quitar();
            else setError('Este presupuesto ya está sin honorarios.');
            return;
        }

        if (valor.trim() === '') {
            setError('Escribí cuánto son los honorarios.');
            return;
        }

        router.post(
            route('presupuestos.honorarios.aplicar', id),
            { tipo, valor: normalizarNumero(valor) },
            opciones,
        );
    };

    const mensaje = error ?? vigente?.error;

    return (
        <SeccionPlegable titulo="Honorarios del representante técnico">
            <form onSubmit={aplicar} className="space-y-4">
                {honorarios && (
                    <p>
                        <strong>
                            Ahora incluye{' '}
                            {honorarios.tipo === 'porcentaje'
                                ? `un ${formatCantidad(honorarios.valor)} % del total de obra`
                                : `un monto fijo de ${formatPesos(honorarios.valor)}`}
                            .
                        </strong>
                    </p>
                )}

                <Opciones
                    nombre="Honorarios del representante técnico"
                    opciones={TIPOS}
                    valor={tipo}
                    onElegir={(elegido) => {
                        setTipo(elegido);
                        setValor('');
                    }}
                    columnas="sm:grid-cols-3"
                />

                {tipo !== 'no' && (
                    <div className="sm:max-w-xs">
                        <InputLabel
                            htmlFor="honorarios"
                            value={
                                tipo === 'porcentaje'
                                    ? '¿Qué porcentaje del total de obra?'
                                    : '¿Cuántos pesos?'
                            }
                        />
                        <CampoNumero
                            id="honorarios"
                            // Un porcentaje admite 4 decimales; un monto en pesos, 2.
                            decimales={tipo === 'monto' ? 2 : 4}
                            value={valor}
                            onChange={setValor}
                            aria-describedby="honorarios-error"
                            className="mt-1 block w-full"
                        />
                    </div>
                )}

                <InputError id="honorarios-error" message={mensaje} />

                <dl
                    aria-live="polite"
                    className="rounded-lg bg-superficie-200 px-4 py-3"
                >
                    <dt>Total de obra</dt>
                    <dd className="break-words text-lg font-bold tabular-nums sm:text-xl">
                        {formatPesos(totalObra)}
                    </dd>
                    <dt className="mt-2">Total ahora</dt>
                    <dd className="break-words text-lg font-bold tabular-nums sm:text-xl">
                        {formatPesos(total)}
                    </dd>
                    <dt className="mt-2">Así quedaría</dt>
                    <dd className="break-words text-xl font-bold tabular-nums text-acento-700 sm:text-2xl">
                        {nuevo ? formatPesos(nuevo) : '—'}
                    </dd>
                </dl>

                <div className="flex flex-col gap-3 sm:flex-row">
                    <SecondaryButton type="submit" disabled={enviando}>
                        Aplicar
                    </SecondaryButton>
                    {honorarios && (
                        <SecondaryButton disabled={enviando} onClick={quitar}>
                            Quitar honorarios
                        </SecondaryButton>
                    )}
                </div>
            </form>
        </SeccionPlegable>
    );
}
