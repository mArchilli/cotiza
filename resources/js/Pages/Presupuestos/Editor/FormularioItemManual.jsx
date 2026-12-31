import CampoDinero from '@/Components/CampoDinero';
import CampoNumero from '@/Components/CampoNumero';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import Tarjeta from '@/Components/Tarjeta';
import TextInput from '@/Components/TextInput';
import { SIN_GUARDAR } from '@/lib/conexion';
import { formatPesos, normalizarNumero, parseNumeroAR } from '@/lib/formato';
import axios from 'axios';
import { useEffect, useRef, useState } from 'react';
import { Opciones } from '../PanelAjuste';
import { problema } from './numeros';
import { mensajeDe } from './useGuardado';

const vacio = { designacion: '', unidad: '', cantidad: '', precio: '' };

/** Las dos formas de ponerle precio a un ítem cargado a mano. */
export const PRECIOS = {
    unitario_manual: { nombre: 'Precio por unidad', campo: 'precio_unitario_manual' },
    total_manual: { nombre: 'Precio total del ítem', campo: 'total_manual' },
};

const CLAVE = 'cotiza-precio-manual';

function ultimaEleccion() {
    try {
        return localStorage.getItem(CLAVE) === 'unitario_manual'
            ? 'unitario_manual'
            : 'total_manual';
    } catch {
        return 'total_manual';
    }
}

/** Los mismos mensajes que el servidor, para no esperar la respuesta. */
export function problemaDe(campo, texto, modo) {
    if (texto.trim() === '') {
        return {
            designacion: 'Falta el nombre del ítem.',
            unidad: 'Falta la unidad. Por ejemplo: m2, u o gl.',
            cantidad: 'Falta la cantidad.',
            precio:
                modo === 'unitario_manual'
                    ? 'Falta el precio por unidad.'
                    : 'Falta el precio total del ítem.',
        }[campo];
    }

    if (campo === 'cantidad') {
        const mal = problema(texto, 4);

        return mal ?? (Number(parseNumeroAR(texto)) > 0 ? null : 'La cantidad tiene que ser mayor que 0.');
    }

    return campo === 'precio' ? problema(texto, 2) : null;
}

/** La otra cuenta mientras se escribe. La hace el servidor, con la misma calculadora. */
function useCuenta(presupuestoId, modo, cantidad, precio) {
    const [cuenta, setCuenta] = useState(null);
    const completo =
        !problemaDe('cantidad', cantidad) && !problemaDe('precio', precio, modo);
    const pedido = completo ? `${modo}|${cantidad}|${precio}` : null;

    useEffect(() => {
        if (!pedido) return;

        const control = new AbortController();
        const espera = setTimeout(() => {
            axios
                .get(route('presupuestos.items.manual.cuenta', presupuestoId), {
                    params: {
                        modo_precio: modo,
                        cantidad: normalizarNumero(cantidad),
                        precio: normalizarNumero(precio),
                    },
                    signal: control.signal,
                })
                .then(({ data }) => setCuenta({ pedido, ...data }))
                // Es solo una ayuda: sin ella se puede agregar igual.
                .catch(() => {});
        }, 300);

        return () => {
            clearTimeout(espera);
            control.abort();
        };
    }, [pedido]);

    return cuenta?.pedido === pedido ? cuenta : null;
}

export default function FormularioItemManual({ presupuestoId, unidades, onAgregar }) {
    const [datos, setDatos] = useState(vacio);
    const [modo, setModo] = useState(ultimaEleccion);
    const [errores, setErrores] = useState({});
    const [enviando, setEnviando] = useState(false);
    const [agregado, setAgregado] = useState('');
    const formulario = useRef(null);
    const ocupado = useRef(false);
    const cuenta = useCuenta(presupuestoId, modo, datos.cantidad, datos.precio);

    const enfocar = (campo) =>
        formulario.current.elements.namedItem(campo)?.focus();

    const elegir = (nuevo) => {
        setModo(nuevo);
        setErrores({});

        try {
            localStorage.setItem(CLAVE, nuevo);
        } catch {
            // Sin almacenamiento, se recuerda mientras dure la pantalla.
        }
    };

    const enviar = async (e) => {
        e.preventDefault();

        // Un doble toque no agrega dos veces.
        if (ocupado.current) return;

        const mal = Object.fromEntries(
            Object.keys(vacio)
                .map((campo) => [campo, problemaDe(campo, datos[campo], modo)])
                .filter(([, mensaje]) => mensaje),
        );
        setErrores(mal);
        setAgregado('');

        if (Object.keys(mal).length > 0) return enfocar(Object.keys(mal)[0]);

        ocupado.current = true;
        setEnviando(true);

        try {
            await onAgregar({
                designacion: datos.designacion,
                unidad: datos.unidad,
                cantidad: normalizarNumero(datos.cantidad),
                modo_precio: modo,
                [PRECIOS[modo].campo]: normalizarNumero(datos.precio),
            });
            setAgregado(datos.designacion.trim());
            setDatos(vacio);
            enfocar('designacion');
        } catch (error) {
            const { status, data } = error.response ?? {};

            if (status === 422) {
                setErrores(
                    Object.fromEntries(
                        Object.entries(data.errors).map(([campo, mensajes]) => [
                            campo === PRECIOS[modo].campo ? 'precio' : campo,
                            mensajes[0],
                        ]),
                    ),
                );
            } else {
                // Lo escrito queda como está.
                setErrores({ general: mensajeDe(error) });
            }
        } finally {
            ocupado.current = false;
            setEnviando(false);
        }
    };

    const campo = (nombre, etiqueta, { Control = TextInput, siguiente, ayuda, texto, ...props }) => (
        <div className="min-w-0">
            <InputLabel htmlFor={`nuevo-${nombre}`} value={etiqueta} />
            <Control
                {...props}
                id={`nuevo-${nombre}`}
                // Sin "name" ni "nombre" en el campo: iPhone ofrece completar con un contacto.
                name={nombre}
                autoComplete="off"
                enterKeyHint={siguiente ? 'next' : 'done'}
                aria-invalid={!!errores[nombre]}
                aria-describedby={ayuda && `ayuda-${nombre}`}
                value={datos[nombre]}
                // Los de número avisan el texto; los de texto, el evento.
                onChange={(e) =>
                    setDatos({ ...datos, [nombre]: texto ? e.target.value : e })
                }
                // Enter pasa al campo siguiente; en el último, agrega.
                onKeyDown={(e) => {
                    if (e.key === 'Enter' && siguiente) {
                        e.preventDefault();
                        enfocar(siguiente);
                    }
                }}
                className="mt-1 block h-14 w-full !text-xl"
            />
            {ayuda && (
                <p id={`ayuda-${nombre}`} className="mt-1 text-texto-600">
                    {ayuda}
                </p>
            )}
            <InputError message={errores[nombre]} className="mt-1" />
        </div>
    );

    return (
        <Tarjeta>
            <form ref={formulario} onSubmit={enviar} noValidate>
                <h2 className="text-2xl font-bold">Agregar un ítem</h2>
                <div className="mt-4 space-y-4">
                    {campo('designacion', 'Nombre del ítem', {
                        texto: true,
                        siguiente: 'unidad',
                        maxLength: 1000,
                    })}
                    <div className="grid gap-4 sm:grid-cols-2">
                        {campo('unidad', 'Unidad', {
                            texto: true,
                            siguiente: 'cantidad',
                            ayuda: 'Por ejemplo: m2, u o gl',
                            maxLength: 20,
                            list: 'unidades',
                        })}
                        {campo('cantidad', 'Cantidad', {
                            Control: CampoNumero,
                            siguiente: 'precio',
                        })}
                    </div>
                    <div>
                        <p className="mb-1 font-bold">¿Qué precio vas a escribir?</p>
                        <Opciones
                            nombre="Qué precio vas a escribir"
                            opciones={Object.entries(PRECIOS).map(([id, p]) => [id, p.nombre])}
                            valor={modo}
                            onElegir={elegir}
                        />
                    </div>
                    <div>
                        {campo('precio', `${PRECIOS[modo].nombre}, en pesos`, {
                            Control: CampoDinero,
                        })}
                        <p aria-live="polite" className="mt-1 break-words text-lg font-bold tabular-nums empty:hidden">
                            {cuenta &&
                                (modo === 'unitario_manual'
                                    ? `Total del ítem: ${formatPesos(cuenta.total)}`
                                    : `${formatPesos(cuenta.porUnidad)} por unidad`)}
                        </p>
                    </div>
                </div>
                <datalist id="unidades">
                    {unidades.map((u) => (
                        <option key={u} value={u} />
                    ))}
                </datalist>

                <InputError message={errores.general ?? errores.modo_precio} className="mt-3" />
                <PrimaryButton disabled={enviando} className="mt-4 !w-full !text-xl">
                    {errores.general === SIN_GUARDAR ? 'Probar de nuevo' : 'Agregar ítem'}
                </PrimaryButton>
                <p role="status" className="mt-2 break-words font-bold text-exito-800 empty:hidden">
                    {agregado && `✓ Agregamos “${agregado}”`}
                </p>
            </form>
        </Tarjeta>
    );
}
