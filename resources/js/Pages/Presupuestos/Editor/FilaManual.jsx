import AreaTexto from '@/Components/AreaTexto';
import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import ModalConfirmacion from '@/Components/ModalConfirmacion';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { esSinRed } from '@/lib/conexion';
import { formatCantidad, formatNumero, formatPesos, parseNumeroAR } from '@/lib/formato';
import axios from 'axios';
import { motion, useReducedMotion } from 'framer-motion';
import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { problemaDe } from './FormularioItemManual';
import { mensajeDe } from './useGuardado';

const PAUSA_MS = 600;

export const columnasManual =
    'xl:grid xl:grid-cols-[3rem_minmax(0,1fr)_8rem_10rem_14rem] xl:items-start xl:gap-4';

const NUMEROS = ['cantidad', 'total_manual'];

// La cantidad, sin ceros de más; el precio, siempre con sus dos decimales.
const escrito = (campo, numero) =>
    campo === 'cantidad' ? formatCantidad(numero) : formatNumero(numero, 2);

const textoDe = (item, campo) =>
    ({
        designacion: item.designacion,
        unidad: item.unidad ?? '',
        cantidad: escrito('cantidad', item.cantidad),
        total_manual: escrito('total_manual', item.totalManual),
    })[campo];

const textosDe = (item) =>
    Object.fromEntries(
        ['designacion', 'unidad', 'cantidad', 'total_manual'].map((campo) => [
            campo,
            textoDe(item, campo),
        ]),
    );

export default function FilaManual({
    presupuestoId,
    item,
    numero,
    cuantos,
    enviar,
    enfocar,
    onEnfocado,
    onInvalido,
}) {
    const [textos, setTextos] = useState(() => textosDe(item));
    const [errores, setErrores] = useState({});
    const [quitando, setQuitando] = useState(false);
    const [destello, setDestello] = useState(0);
    // Lo escrito que todavía no se guardó.
    const sucios = useRef(new Set());
    const actuales = useRef(textos);
    const espera = useRef(null);
    const fila = useRef(null);
    const sinAnimaciones = useReducedMotion();

    const url = (ruta) => route(ruta, [presupuestoId, item.id]);

    // Sin internet, además del aviso va un botón que repite lo que no salió.
    const fallo = (error, repetir) =>
        setErrores((antes) => ({
            ...antes,
            general: mensajeDe(error),
            repetir: esSinRed(error) ? repetir : null,
        }));

    function guardar() {
        clearTimeout(espera.current);

        const datos = {};
        const mal = {};

        for (const campo of sucios.current) {
            const problema = problemaDe(campo, actuales.current[campo]);

            if (problema) mal[campo] = problema;
            else datos[campo] = actuales.current[campo];
        }

        setErrores(mal);
        onInvalido(item.id, Object.keys(mal).length > 0);

        const campos = Object.keys(datos);

        if (campos.length === 0) return;

        campos.forEach((campo) => sucios.current.delete(campo));
        enviar(() => axios.patch(url('presupuestos.items.manual.update'), datos)).catch(
            (error) => {
                campos.forEach((campo) => sucios.current.add(campo));
                fallo(error, () => ultimoGuardar.current());
            },
        );
    }

    const escribir = (campo, valor) => {
        actuales.current = { ...actuales.current, [campo]: valor };
        setTextos(actuales.current);
    };

    const cambiar = (campo) => (e) => {
        escribir(campo, e.target.value);
        sucios.current.add(campo);
        clearTimeout(espera.current);
        espera.current = setTimeout(() => ultimoGuardar.current(), PAUSA_MS);
    };

    // Al salir del campo: se guarda y queda escrito en formato argentino.
    const salir = (campo) => () => {
        guardar();

        if (!NUMEROS.includes(campo)) return;

        const limpio = parseNumeroAR(actuales.current[campo]);

        // Con algo mal (tres decimales, por ejemplo) no se redondea: queda a la vista.
        if (limpio !== null && !problemaDe(campo, actuales.current[campo])) {
            escribir(campo, escrito(campo, limpio));
        }
    };

    // El nombre se ve entero, también con la letra grande.
    useLayoutEffect(() => {
        const ajustar = () => {
            const area = document.getElementById(`designacion-${item.id}`);
            area.style.height = 'auto';
            area.style.height = `${area.scrollHeight + area.offsetHeight - area.clientHeight}px`;
        };

        ajustar();
        // Al girar el teléfono cambia el ancho; las fuentes pueden llegar después.
        document.fonts?.ready.then(() => document.getElementById(`designacion-${item.id}`) && ajustar());
        window.addEventListener('resize', ajustar);

        return () => window.removeEventListener('resize', ajustar);
    }, [item.id, textos.designacion]);

    // El servidor puede devolverlo distinto (la unidad en minúsculas).
    useEffect(() => {
        if (sucios.current.has('unidad')) return;
        if (document.activeElement?.id === `unidad-${item.id}`) return;

        escribir('unidad', textoDe(item, 'unidad'));
    }, [item.unidad]);

    // Lo que quede sin guardar se manda al salir de la pantalla.
    const ultimoGuardar = useRef(guardar);
    ultimoGuardar.current = guardar;
    useEffect(
        () => () => {
            ultimoGuardar.current();
            onInvalido(item.id, false);
        },
        [],
    );

    useEffect(() => {
        if (enfocar?.id !== item.id) return;

        const campo =
            Object.keys(errores).find((c) => c in actuales.current) ??
            (enfocar.campo === 'cantidad' ? 'cantidad' : 'total_manual');
        document.getElementById(`${campo}-${item.id}`)?.focus({ preventScroll: true });
        fila.current?.scrollIntoView({
            block: 'center',
            behavior: sinAnimaciones ? 'auto' : 'smooth',
        });
        setDestello((n) => n + 1);
        onEnfocado();
    }, [enfocar, item.id, onEnfocado, sinAnimaciones]);

    // Se manda la posición de destino: repetirlo no la mueve dos veces.
    const mover = (posicion) => {
        const repetir = () => mover(posicion);
        guardar();
        enviar(() => axios.patch(url('presupuestos.items.posicion'), { posicion })).then(
            () => setErrores((antes) => ({ ...antes, general: null, repetir: null })),
            (error) => fallo(error, repetir),
        );
    };

    const quitar = () => {
        setQuitando(false);
        sucios.current.clear();
        clearTimeout(espera.current);
        enviar(() => axios.delete(url('presupuestos.items.destroy'))).catch((error) =>
            fallo(error, quitar),
        );
    };

    const campo = (nombre, etiqueta, props) => {
        const Control = nombre === 'designacion' ? AreaTexto : TextInput;

        return (
            <div className="min-w-0">
                <label
                    htmlFor={`${nombre}-${item.id}`}
                    className="mb-1 block text-base font-bold xl:sr-only"
                >
                    {etiqueta}
                </label>
                <Control
                    {...props}
                    id={`${nombre}-${item.id}`}
                    autoComplete="off"
                    aria-label={`${etiqueta} del ítem ${numero}`}
                    aria-invalid={!!errores[nombre]}
                    value={textos[nombre]}
                    onChange={cambiar(nombre)}
                    onBlur={salir(nombre)}
                    onKeyDown={(e) => e.key === 'Enter' && (e.preventDefault(), e.target.blur())}
                />
                <InputError message={errores[nombre]} className="mt-1" />
            </div>
        );
    };

    return (
        <motion.li
            ref={fila}
            layout={sinAnimaciones ? false : 'position'}
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.2 }}
            className="relative rounded-xl border border-superficie-300 bg-superficie-50 px-4 py-4 xl:rounded-none xl:border-0 xl:border-b"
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
            <div className={`relative space-y-3 xl:space-y-0 ${columnasManual}`}>
                <p className="text-lg font-bold tabular-nums xl:pt-3">
                    <span className="xl:sr-only">Ítem </span>
                    {numero}
                </p>
                {campo('designacion', 'Nombre del ítem', {
                    rows: 2,
                    maxLength: 1000,
                    className: 'block w-full resize-none overflow-hidden !text-lg font-bold',
                })}
                <div className="grid grid-cols-2 gap-3 xl:contents">
                    {campo('unidad', 'Unidad', {
                        list: 'unidades',
                        maxLength: 20,
                        className: 'block h-14 w-full !text-xl',
                    })}
                    {campo('cantidad', 'Cantidad', {
                        inputMode: 'decimal',
                        className: 'block h-14 w-full text-right !text-xl font-bold tabular-nums',
                    })}
                </div>
                <div className="min-w-0">
                    {campo('total_manual', 'Precio final', {
                        inputMode: 'decimal',
                        className: 'block h-14 w-full text-right !text-2xl font-bold tabular-nums text-acento-700 xl:!text-xl',
                    })}
                    {item.precioUnidad !== null && (
                        <p className="mt-1 break-words text-right text-xs tabular-nums text-texto-600">
                            {formatPesos(item.precioUnidad)} por unidad
                        </p>
                    )}
                    {item.importe !== item.importeBase && (
                        <p className="break-words text-right text-sm font-bold tabular-nums">
                            Con el ajuste: {formatPesos(item.importe)}
                        </p>
                    )}
                </div>
            </div>

            <div className="relative mt-3 flex flex-wrap gap-3 *:flex-1 sm:*:flex-none xl:justify-end">
                <SecondaryButton
                    aria-label={`Subir el ítem ${numero}`}
                    disabled={numero === 1}
                    onClick={() => mover(numero - 1)}
                >
                    Subir
                </SecondaryButton>
                <SecondaryButton
                    aria-label={`Bajar el ítem ${numero}`}
                    disabled={numero === cuantos}
                    onClick={() => mover(numero + 1)}
                >
                    Bajar
                </SecondaryButton>
                <SecondaryButton
                    aria-label={`Quitar el ítem ${numero}`}
                    onClick={() => setQuitando(true)}
                    className="!border-peligro-600 !text-peligro-700 hover:!bg-peligro-50"
                >
                    Quitar
                </SecondaryButton>
            </div>

            <InputError message={errores.general} className="relative mt-2" />
            {errores.repetir && (
                <SecondaryButton onClick={errores.repetir} className="relative mt-2">
                    Probar de nuevo
                </SecondaryButton>
            )}

            <ModalConfirmacion
                show={quitando}
                titulo="¿Quitar este ítem?"
                onClose={() => setQuitando(false)}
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
