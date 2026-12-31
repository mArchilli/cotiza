import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import ModalConfirmacion from '@/Components/ModalConfirmacion';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { esSinRed } from '@/lib/conexion';
import { formatCantidad, formatPesos, parseNumeroAR } from '@/lib/formato';
import axios from 'axios';
import { motion, useReducedMotion } from 'framer-motion';
import { useEffect, useRef, useState } from 'react';
import { MODOS } from '../modos';
import HojaPrecio from './HojaPrecio';
import { problema } from './numeros';
import { mensajeDe } from './useGuardado';

const PAUSA_MS = 600;

export const columnas =
    'xl:grid xl:grid-cols-[minmax(0,1fr)_12rem_13rem_11rem_13rem] xl:gap-4';

export default function FilaItem({
    presupuestoId,
    item,
    rubro,
    enviar,
    enfocar,
    onEnfocado,
}) {
    const [cantidadTexto, setCantidad] = useState(formatCantidad(item.cantidad));
    const [errores, setErrores] = useState({});
    const [abierto, setAbierto] = useState(null);
    const [destello, setDestello] = useState(0);
    const texto = useRef(cantidadTexto);
    const actual = useRef(item);
    actual.current = item;
    const sucio = useRef(false);
    const espera = useRef(null);
    const fila = useRef(null);
    const cantidad = useRef(null);
    const sinAnimaciones = useReducedMotion();

    const nombre = item.codigo ?? 'ítem agregado a mano';

    // Sin internet, además del aviso va un botón que repite lo que no salió.
    const fallo = (error, repetir) =>
        setErrores({
            general: mensajeDe(error),
            repetir: esSinRed(error) ? repetir : null,
        });

    const parchear = (datos) =>
        enviar(() =>
            axios.patch(
                route('presupuestos.items.update', [presupuestoId, item.id]),
                datos,
            ),
        );

    function guardar() {
        clearTimeout(espera.current);

        if (!sucio.current) return;

        const mal = problema(texto.current, 4);
        setErrores({ cantidad: mal });

        if (mal) return;

        sucio.current = false;
        parchear({
            modo_precio: actual.current.modo,
            cantidad: texto.current,
        }).catch((error) => {
            sucio.current = true;
            fallo(error, () => ultimoGuardar.current());
        });
    }

    const cambiar = (valor) => {
        texto.current = valor;
        setCantidad(valor);
        sucio.current = true;
        clearTimeout(espera.current);
        espera.current = setTimeout(guardar, PAUSA_MS);
    };

    // Al salir del campo: se guarda y queda escrito en formato argentino.
    const salir = () => {
        guardar();
        const numero = parseNumeroAR(texto.current);

        if (numero !== null && !numero.startsWith('-')) {
            texto.current = formatCantidad(numero);
            setCantidad(texto.current);
        }
    };

    // Lo que quede sin guardar se manda al salir de la pantalla.
    const ultimoGuardar = useRef(guardar);
    ultimoGuardar.current = guardar;
    useEffect(() => () => ultimoGuardar.current(), []);

    const abrirPrecio = () => {
        guardar();
        setAbierto('precio');
    };

    useEffect(() => {
        if (enfocar?.id !== item.id) return;

        const destino =
            enfocar.campo === 'precio'
                ? document.getElementById(`precio-${item.id}`)
                : cantidad.current;
        destino?.focus({ preventScroll: true });
        fila.current?.scrollIntoView({
            block: 'center',
            behavior: sinAnimaciones ? 'auto' : 'smooth',
        });
        setDestello((n) => n + 1);
        onEnfocado();
    }, [enfocar, item.id, onEnfocado, sinAnimaciones]);

    const quitar = () => {
        setAbierto(null);
        sucio.current = false;
        enviar(() =>
            axios.delete(
                route('presupuestos.items.destroy', [presupuestoId, item.id]),
            ),
        ).then(
            () => setErrores({}),
            (error) => fallo(error, quitar),
        );
    };

    const darPorRevisado = () =>
        enviar(() =>
            axios.post(
                route('presupuestos.items.revisado', [presupuestoId, item.id]),
            ),
        ).then(
            () => setErrores({}),
            (error) => fallo(error, darPorRevisado),
        );

    const faltaPrecio =
        !item.revisarPrecio &&
        item.codigo !== null &&
        item.modo === 'unitario_manual' &&
        item.precioManual === null;

    return (
        <motion.li
            ref={fila}
            layout="position"
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.2 }}
            className="relative px-4 py-5"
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
            {item.revisarPrecio && (
                <div className="relative mb-4 rounded-xl border-2 border-alerta-600 bg-alerta-100 p-4 text-alerta-900">
                    <p className="text-lg font-bold">
                        Revisá este precio: no estaba en el preciario nuevo
                    </p>
                    <div className="mt-3 flex flex-col gap-3 sm:flex-row">
                        <PrimaryButton
                            type="button"
                            id={`precio-${item.id}`}
                            onClick={abrirPrecio}
                        >
                            Cambiar precio
                        </PrimaryButton>
                        <SecondaryButton onClick={darPorRevisado} className="bg-superficie-50">
                            Está bien así
                        </SecondaryButton>
                    </div>
                </div>
            )}
            <div className={`relative space-y-4 xl:space-y-0 ${columnas}`}>
                <div className="min-w-0">
                    <p className="break-words text-lg font-bold xl:text-base">
                        {item.designacion}
                    </p>
                    <p className="mt-1 break-words text-xs text-texto-600">
                        {item.codigo === null
                            ? 'Agregado a mano'
                            : `Código ${item.codigo}`}
                        {' · '}
                        {rubro}
                    </p>
                </div>

                <div>
                    <label
                        htmlFor={`cantidad-${item.id}`}
                        className="mb-1 block text-base font-bold xl:sr-only"
                    >
                        Cantidad
                        {item.modo === 'total_manual' && ' (si querés)'}
                    </label>
                    <div className="flex flex-wrap items-center gap-2">
                        <TextInput
                            ref={cantidad}
                            id={`cantidad-${item.id}`}
                            inputMode="decimal"
                            autoComplete="off"
                            aria-label={`Cantidad de ${nombre}`}
                            aria-invalid={!!errores.cantidad}
                            value={cantidadTexto}
                            onChange={(e) => cambiar(e.target.value)}
                            onBlur={salir}
                            onKeyDown={(e) => e.key === 'Enter' && e.target.blur()}
                            className="h-14 w-0 min-w-24 flex-1 text-right !text-2xl font-bold tabular-nums"
                        />
                        <span className="text-lg font-bold">{item.unidad}</span>
                    </div>
                    <InputError message={errores.cantidad} className="mt-1" />
                </div>

                <div className="min-w-0 xl:text-right">
                    <p className="text-xs text-texto-600">{MODOS[item.modo]}</p>
                    {item.modo !== 'total_manual' && (
                        <p className="break-words text-lg font-bold tabular-nums">
                            {item.modo === 'preciario'
                                ? formatPesos(item.precioPreciario ?? 0)
                                : item.precioManual === null
                                  ? 'Sin precio'
                                  : formatPesos(item.precioManual)}
                        </p>
                    )}
                </div>

                <div className="rounded-lg bg-superficie-100 px-3 py-2 xl:bg-transparent xl:p-0 xl:text-right">
                    <p className="text-xs text-texto-600 xl:sr-only">Importe</p>
                    <p className="break-words text-2xl font-bold tabular-nums text-acento-700 xl:text-xl">
                        {formatPesos(item.importe)}
                    </p>
                    {item.importe !== item.importeBase && (
                        <p className="text-xs tabular-nums text-texto-600">
                            sin ajuste: {formatPesos(item.importeBase)}
                        </p>
                    )}
                </div>

                <div className="flex flex-wrap gap-3 *:flex-1 xl:flex-col">
                    {!item.revisarPrecio && (
                        <SecondaryButton id={`precio-${item.id}`} onClick={abrirPrecio}>
                            Cambiar precio
                        </SecondaryButton>
                    )}
                    <SecondaryButton
                        aria-label={`Quitar ${nombre}`}
                        onClick={() => setAbierto('quitar')}
                        className="!border-peligro-600 !text-peligro-700 hover:!bg-peligro-50"
                    >
                        Quitar
                    </SecondaryButton>
                </div>
            </div>

            {faltaPrecio && (
                <p className="relative mt-3 rounded-xl bg-alerta-100 px-4 py-3 font-bold text-alerta-900">
                    Falta el precio de este ítem. Tocá “Cambiar precio” para
                    escribirlo.
                </p>
            )}
            <InputError
                message={errores.general ?? errores.modo_precio}
                className="relative mt-2"
            />
            {errores.repetir && (
                <SecondaryButton onClick={errores.repetir} className="relative mt-2">
                    Probar de nuevo
                </SecondaryButton>
            )}

            <HojaPrecio
                show={abierto === 'precio'}
                item={item}
                onClose={() => setAbierto(null)}
                onGuardar={(datos) =>
                    parchear({
                        ...datos,
                        // La cantidad escrita viaja junta, si se entiende.
                        ...(!problema(texto.current, 4) && { cantidad: texto.current }),
                    })
                }
            />

            <ModalConfirmacion
                show={abierto === 'quitar'}
                titulo="¿Quitar este ítem?"
                onClose={() => setAbierto(null)}
                boton={
                    <DangerButton type="button" onClick={quitar}>
                        Sí, quitar el ítem
                    </DangerButton>
                }
            >
                <p className="break-words">{item.designacion}</p>
            </ModalConfirmacion>
        </motion.li>
    );
}
