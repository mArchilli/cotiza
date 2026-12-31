import AreaTexto from '@/Components/AreaTexto';
import CampoDinero from '@/Components/CampoDinero';
import CampoNumero from '@/Components/CampoNumero';
import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import ModalConfirmacion from '@/Components/ModalConfirmacion';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { esSinRed } from '@/lib/conexion';
import {
    formatCantidad,
    formatNumero,
    formatPesos,
    normalizarNumero,
    parseNumeroAR,
} from '@/lib/formato';
import axios from 'axios';
import { motion, useReducedMotion } from 'framer-motion';
import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { PRECIOS, problemaDe } from './FormularioItemManual';
import { mensajeDe } from './useGuardado';

const PAUSA_MS = 600;

export const columnasManual =
    'xl:grid xl:grid-cols-[3rem_minmax(0,1fr)_8rem_10rem_18rem] xl:items-start xl:gap-4';

const NUMEROS = ['cantidad', 'precio'];

// La cantidad, sin ceros de más; el precio, siempre con sus dos decimales.
const escrito = (campo, numero) => {
    if (campo === 'cantidad') return formatCantidad(numero);

    return numero === null ? '' : formatNumero(numero, 2);
};

/** El precio que escribió la persona: por unidad o total, según el ítem. */
const precioDe = (item) =>
    item.modo === 'unitario_manual' ? item.precioManual : item.totalManual;

const textoDe = (item, campo) =>
    ({
        designacion: item.designacion,
        unidad: item.unidad ?? '',
        cantidad: escrito('cantidad', item.cantidad),
        precio: escrito('precio', precioDe(item)),
    })[campo];

const textosDe = (item) =>
    Object.fromEntries(
        ['designacion', 'unidad', 'cantidad', 'precio'].map((campo) => [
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
    // Mientras pasa de un precio al otro no se puede escribir en él.
    const [cambiando, setCambiando] = useState(false);
    const unitario = item.modo === 'unitario_manual';
    const otro = unitario ? 'total_manual' : 'unitario_manual';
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
            const texto = actuales.current[campo];
            const problema = problemaDe(campo, texto, item.modo);

            if (problema) mal[campo] = problema;
            else if (campo === 'precio') {
                datos.modo_precio = item.modo;
                datos[PRECIOS[item.modo].campo] = normalizarNumero(texto);
            } else {
                datos[campo] = NUMEROS.includes(campo) ? normalizarNumero(texto) : texto;
            }
        }

        setErrores(mal);
        onInvalido(item.id, Object.keys(mal).length > 0);

        const campos = [...sucios.current].filter((campo) => !mal[campo]);

        if (campos.length === 0) return;

        campos.forEach((campo) => sucios.current.delete(campo));
        enviar(() => axios.patch(url('presupuestos.items.manual.update'), datos)).catch(
            (error) => {
                campos.forEach((campo) => sucios.current.add(campo));
                fallo(error, () => ultimoGuardar.current());
            },
        );
    }

    // Se conserva el total: la cuenta la hace el servidor.
    const cambiarPrecio = (modo) => {
        guardar();

        const mal = ['cantidad', 'precio'].some(
            (campo) => problemaDe(campo, actuales.current[campo], item.modo),
        );

        // Con algo mal escrito no se convierte: primero hay que corregirlo.
        if (mal) {
            setErrores({
                cantidad: problemaDe('cantidad', actuales.current.cantidad),
                precio: problemaDe('precio', actuales.current.precio, item.modo),
            });

            return;
        }

        setCambiando(true);
        enviar(() => axios.patch(url('presupuestos.items.manual.update'), { modo_precio: modo }))
            .then(
                () => setErrores({}),
                (error) => fallo(error, () => cambiarPrecio(modo)),
            )
            .finally(() => setCambiando(false));
    };

    const escribir = (campo, valor) => {
        actuales.current = { ...actuales.current, [campo]: valor };
        setTextos(actuales.current);
    };

    const cambiar = (campo) => (valor) => {
        // Los campos de número avisan el texto; los de texto, el evento.
        escribir(campo, NUMEROS.includes(campo) ? valor : valor.target.value);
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
        if (limpio !== null && !problemaDe(campo, actuales.current[campo], item.modo)) {
            escribir(campo, escrito(campo, limpio));
        }
    };

    // Al convertir el precio (o recalcularlo), el campo muestra el nuevo.
    useEffect(() => {
        if (sucios.current.has('precio')) return;
        if (document.activeElement?.id === `precio-${item.id}`) return;

        escribir('precio', textoDe(item, 'precio'));
    }, [item.modo, item.precioManual, item.totalManual]);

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
            (enfocar.campo === 'cantidad' ? 'cantidad' : 'precio');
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

    const CONTROLES = { designacion: AreaTexto, cantidad: CampoNumero, precio: CampoDinero };

    const campo = (nombre, etiqueta, { visible = false, ...props }) => {
        const Control = CONTROLES[nombre] ?? TextInput;

        return (
            <div className="min-w-0">
                <label
                    htmlFor={`${nombre}-${item.id}`}
                    className={`mb-1 block text-base font-bold ${visible ? '' : 'xl:sr-only'}`}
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
                    enterKeyHint="done"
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
                        className: 'block h-14 w-full text-right !text-xl font-bold tabular-nums',
                    })}
                </div>
                <div className="min-w-0">
                    {campo('precio', unitario ? 'Escribiste: precio por unidad' : 'Escribiste: precio total', {
                        visible: true,
                        disabled: cambiando,
                        className: 'block h-14 w-full text-right !text-2xl font-bold tabular-nums text-acento-700 xl:!text-xl',
                    })}
                    {/* El otro valor, calculado. */}
                    {unitario ? (
                        <p className="mt-1 break-words text-right font-bold tabular-nums">
                            Total del ítem: {formatPesos(item.importeBase)}
                        </p>
                    ) : (
                        item.precioUnidad !== null && (
                            <p className="mt-1 break-words text-right tabular-nums text-texto-700">
                                {formatPesos(item.precioUnidad)} por unidad
                            </p>
                        )
                    )}
                    {item.importe !== item.importeBase && (
                        <p className="break-words text-right text-sm font-bold tabular-nums">
                            Con el ajuste: {formatPesos(item.importe)}
                        </p>
                    )}
                    <SecondaryButton
                        disabled={cambiando}
                        onClick={() => cambiarPrecio(otro)}
                        className="mt-2 !w-full !px-2"
                    >
                        {unitario ? 'Cambiar a precio total' : 'Cambiar a precio por unidad'}
                    </SecondaryButton>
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
