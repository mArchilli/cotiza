import Importe from '@/Components/Importe';
import InputError from '@/Components/InputError';
import Select from '@/Components/Select';
import TextInput from '@/Components/TextInput';
import { formatCantidad, formatPesos, parseNumeroAR } from '@/lib/formato';
import axios from 'axios';
import { motion, useReducedMotion } from 'framer-motion';
import { useEffect, useRef, useState } from 'react';
import { mensajeDe } from './useGuardado';

const PAUSA_MS = 600;

// Qué se edita en cada modo, con el nombre que espera el servidor.
const CAMPO_DE_MODO = {
    unitario_manual: ['unitario', 'precio_unitario_manual', 4],
    total_manual: ['total', 'total_manual', 2],
};

export const columnas =
    'lg:grid lg:grid-cols-[minmax(0,1fr)_9rem_15rem_9rem_5rem] lg:gap-4';

function problema(texto, decimales) {
    if (texto.trim() === '') return null;

    const numero = parseNumeroAR(texto);

    if (numero === null) return 'Escribí un número, por ejemplo 1.234,56.';
    if (numero.startsWith('-')) return 'No puede ser negativo.';
    if ((numero.split('.')[1] ?? '').replace(/0+$/, '').length > decimales) {
        return `Hasta ${decimales} decimales.`;
    }

    return null;
}

export default function FilaItem({
    presupuestoId,
    item,
    enviar,
    enfocar,
    onEnfocado,
}) {
    const inicial = {
        modo: item.modo,
        cantidad: formatCantidad(item.cantidad),
        unitario: formatCantidad(item.precioManual),
        total: formatCantidad(item.totalManual),
    };
    const [borrador, setBorrador] = useState(inicial);
    const [errores, setErrores] = useState({});
    const [confirmando, setConfirmando] = useState(false);
    const [destello, setDestello] = useState(0);
    const actual = useRef(inicial);
    const sucio = useRef(false);
    const espera = useRef(null);
    const fila = useRef(null);
    const cantidad = useRef(null);
    const total = useRef(null);
    const sinAnimaciones = useReducedMotion();

    const cambiar = (cambios) => {
        actual.current = { ...actual.current, ...cambios };
        setBorrador(actual.current);
        sucio.current = true;
        clearTimeout(espera.current);
        espera.current = setTimeout(guardar, PAUSA_MS);
    };

    function guardar() {
        clearTimeout(espera.current);

        if (!sucio.current) return;

        const valores = actual.current;
        const [clave, campo, decimales] = CAMPO_DE_MODO[valores.modo] ?? [];
        const nuevos = {
            cantidad: problema(valores.cantidad, 4),
            ...(clave && { [campo]: problema(valores[clave], decimales) }),
        };
        setErrores(nuevos);

        if (Object.values(nuevos).some(Boolean)) return;

        sucio.current = false;
        enviar(() =>
            axios.patch(
                route('presupuestos.items.update', [presupuestoId, item.id]),
                {
                    modo_precio: valores.modo,
                    cantidad: valores.cantidad,
                    ...(clave && { [campo]: valores[clave] }),
                },
            ),
        ).catch((error) => {
            sucio.current = true;
            setErrores({ general: mensajeDe(error) });
        });
    }

    // Lo que quede sin guardar se manda al salir de la pantalla.
    const ultimoGuardar = useRef(guardar);
    ultimoGuardar.current = guardar;
    useEffect(() => () => ultimoGuardar.current(), []);

    // Al salir del campo: se guarda y queda escrito en formato argentino.
    const salir = (clave) => () => {
        guardar();
        const numero = parseNumeroAR(actual.current[clave]);

        if (numero !== null && !numero.startsWith('-')) {
            actual.current = {
                ...actual.current,
                [clave]: formatCantidad(numero),
            };
            setBorrador(actual.current);
        }
    };

    const cambiarModo = (modo) => {
        guardar();
        cambiar({ modo });
        guardar();
    };

    useEffect(() => {
        if (enfocar?.id !== item.id) return;

        const campo =
            actual.current.modo === 'total_manual' ? total : cantidad;
        campo.current?.focus();
        fila.current?.scrollIntoView({
            block: 'center',
            behavior: sinAnimaciones ? 'auto' : 'smooth',
        });
        setDestello((n) => n + 1);
        onEnfocado();
    }, [enfocar, item.id, onEnfocado, sinAnimaciones]);

    const quitar = () =>
        enviar(() =>
            axios.delete(
                route('presupuestos.items.destroy', [presupuestoId, item.id]),
            ),
        ).catch((error) => setErrores({ general: mensajeDe(error) }));

    const sinPrecioDeLista =
        item.precioPreciario === null || Number(item.precioPreciario) === 0;
    const faltaPrecio =
        item.codigo !== null &&
        borrador.modo === 'unitario_manual' &&
        sinPrecioDeLista &&
        borrador.unitario.trim() === '';
    const nombre = item.codigo ?? 'ítem libre';

    const entrada = (clave, etiqueta, ref, error, extra = {}) => (
        <>
            <TextInput
                ref={ref}
                inputMode="decimal"
                autoComplete="off"
                aria-label={`${etiqueta} de ${nombre}`}
                aria-invalid={!!error}
                value={borrador[clave]}
                onChange={(e) => cambiar({ [clave]: e.target.value })}
                onBlur={salir(clave)}
                onKeyDown={(e) => e.key === 'Enter' && e.target.blur()}
                className="block w-full min-w-0 text-right tabular-nums"
                {...extra}
            />
            <InputError message={error} className="mt-1" />
        </>
    );

    return (
        <motion.li
            ref={fila}
            layout="position"
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.2 }}
            className="relative px-4 py-4"
        >
            {destello > 0 && (
                <motion.span
                    key={destello}
                    aria-hidden="true"
                    initial={{ opacity: 1 }}
                    animate={{ opacity: 0 }}
                    transition={{ duration: 1.6 }}
                    className="pointer-events-none absolute inset-0 bg-acento-100"
                />
            )}
            <div className={`relative space-y-3 lg:space-y-0 ${columnas}`}>
                <p className="min-w-0 break-words text-sm">
                    <span
                        className={`me-2 font-bold tabular-nums ${item.codigo ? '' : 'rounded bg-superficie-200 px-1.5 text-xs'}`}
                    >
                        {item.codigo ?? 'Libre'}
                    </span>
                    {item.designacion}
                </p>

                <div>
                    <p className="mb-1 text-xs text-texto-600 lg:hidden">
                        Cantidad
                        {borrador.modo === 'total_manual' && ' (opcional)'}
                    </p>
                    <div className="flex items-start gap-2">
                        <div className="min-w-0 flex-1">
                            {entrada(
                                'cantidad',
                                'Cantidad',
                                cantidad,
                                errores.cantidad,
                            )}
                        </div>
                        <span className="w-9 shrink-0 pt-2.5 text-sm text-texto-600">
                            {item.unidad}
                        </span>
                    </div>
                </div>

                <div className="space-y-2">
                    <Select
                        aria-label={`Modo de precio de ${nombre}`}
                        value={borrador.modo}
                        onChange={(e) => cambiarModo(e.target.value)}
                        className="block w-full"
                    >
                        {item.codigo !== null && (
                            <option
                                value="preciario"
                                disabled={item.precioPreciario === null}
                            >
                                Preciario
                            </option>
                        )}
                        <option value="unitario_manual">
                            Precio unitario propio
                        </option>
                        <option value="total_manual">
                            Precio final directo
                        </option>
                    </Select>

                    {borrador.modo === 'preciario' && (
                        <Importe
                            valor={item.precioPreciario ?? 0}
                            className="text-sm"
                        />
                    )}

                    {borrador.modo === 'unitario_manual' && (
                        <div>
                            {entrada(
                                'unitario',
                                'Precio unitario',
                                null,
                                errores.precio_unitario_manual,
                                { placeholder: 'Precio unitario' },
                            )}
                            {item.precioPreciario !== null && (
                                <p className="mt-1 text-right text-xs text-texto-600">
                                    Preciario:{' '}
                                    {formatPesos(item.precioPreciario)} ·{' '}
                                    <button
                                        type="button"
                                        onClick={() => cambiarModo('preciario')}
                                        className="font-semibold text-primario-700 underline"
                                    >
                                        Volver al preciario
                                    </button>
                                </p>
                            )}
                        </div>
                    )}

                    {borrador.modo === 'total_manual' && (
                        <div>
                            {entrada(
                                'total',
                                'Precio final',
                                total,
                                errores.total_manual,
                                { placeholder: 'Precio final' },
                            )}
                        </div>
                    )}
                </div>

                <div className="flex items-baseline justify-between gap-3 lg:block">
                    <span className="text-xs text-texto-600 lg:hidden">
                        Importe
                    </span>
                    <div>
                        <Importe valor={item.importe} className="font-bold" />
                        {item.importe !== item.importeBase && (
                            <p className="text-right text-xs tabular-nums text-texto-500">
                                sin ajuste: {formatPesos(item.importeBase)}
                            </p>
                        )}
                    </div>
                </div>

                <div className="flex justify-end text-sm lg:block lg:text-right">
                    {confirmando ? (
                        <span className="inline-flex gap-3 lg:flex-col lg:gap-1">
                            <button
                                type="button"
                                onClick={quitar}
                                className="rounded font-bold text-peligro-700 underline focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                            >
                                Sí, quitar
                            </button>
                            <button
                                type="button"
                                autoFocus
                                onClick={() => setConfirmando(false)}
                                className="rounded text-texto-600 underline focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                            >
                                No
                            </button>
                        </span>
                    ) : (
                        <button
                            type="button"
                            aria-label={`Quitar ${nombre}`}
                            onClick={() => setConfirmando(true)}
                            className="rounded font-semibold text-peligro-700 underline focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                        >
                            Quitar
                        </button>
                    )}
                </div>
            </div>

            {faltaPrecio && (
                <p className="relative mt-2 rounded-lg bg-alerta-100 px-3 py-2 text-sm font-semibold text-alerta-800">
                    Cargá el precio unitario:{' '}
                    {item.precioPreciario === null
                        ? 'este ítem no tiene precio en el preciario.'
                        : 'este ítem figura en $ 0 en el preciario.'}
                </p>
            )}
            <InputError
                message={errores.general ?? errores.modo_precio}
                className="relative mt-2"
            />
        </motion.li>
    );
}
