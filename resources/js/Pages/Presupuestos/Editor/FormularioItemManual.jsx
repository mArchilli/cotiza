import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import Tarjeta from '@/Components/Tarjeta';
import TextInput from '@/Components/TextInput';
import { SIN_GUARDAR } from '@/lib/conexion';
import { parseNumeroAR } from '@/lib/formato';
import { useRef, useState } from 'react';
import { problema } from './numeros';
import { mensajeDe } from './useGuardado';

const vacio = { designacion: '', unidad: '', cantidad: '', total_manual: '' };

const CAMPOS = [
    { nombre: 'designacion', etiqueta: 'Nombre del ítem', ancho: 'sm:col-span-3', maxLength: 1000 },
    { nombre: 'unidad', etiqueta: 'Unidad', ayuda: 'Por ejemplo: m2, u o gl', maxLength: 20, list: 'unidades' },
    { nombre: 'cantidad', etiqueta: 'Cantidad', inputMode: 'decimal' },
    { nombre: 'total_manual', etiqueta: 'Precio final del ítem', ayuda: 'El total, en pesos', inputMode: 'decimal' },
];

/** Los mismos mensajes que el servidor, para no esperar la respuesta. */
export function problemaDe(campo, texto) {
    if (texto.trim() === '') {
        return {
            designacion: 'Falta el nombre del ítem.',
            unidad: 'Falta la unidad. Por ejemplo: m2, u o gl.',
            cantidad: 'Falta la cantidad.',
            total_manual: 'Falta el precio final del ítem.',
        }[campo];
    }

    if (campo === 'cantidad') {
        const mal = problema(texto, 4);

        return mal ?? (Number(parseNumeroAR(texto)) > 0 ? null : 'La cantidad tiene que ser mayor que 0.');
    }

    return campo === 'total_manual' ? problema(texto, 2) : null;
}

export default function FormularioItemManual({ unidades, onAgregar }) {
    const [datos, setDatos] = useState(vacio);
    const [errores, setErrores] = useState({});
    const [enviando, setEnviando] = useState(false);
    const [agregado, setAgregado] = useState('');
    const formulario = useRef(null);
    const ocupado = useRef(false);

    const enfocar = (campo) =>
        formulario.current.elements.namedItem(campo)?.focus();

    const enviar = async (e) => {
        e.preventDefault();

        // Un doble toque no agrega dos veces.
        if (ocupado.current) return;

        const mal = Object.fromEntries(
            CAMPOS.map(({ nombre }) => [nombre, problemaDe(nombre, datos[nombre])]).filter(
                ([, mensaje]) => mensaje,
            ),
        );
        setErrores(mal);
        setAgregado('');

        if (Object.keys(mal).length > 0) return enfocar(Object.keys(mal)[0]);

        ocupado.current = true;
        setEnviando(true);

        try {
            await onAgregar(datos);
            setAgregado(datos.designacion.trim());
            setDatos(vacio);
            enfocar('designacion');
        } catch (error) {
            const { status, data } = error.response ?? {};

            if (status === 422) {
                setErrores(
                    Object.fromEntries(Object.entries(data.errors).map(([k, v]) => [k, v[0]])),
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

    // Enter pasa al campo siguiente; en el último, agrega.
    const tecla = (i) => (e) => {
        if (e.key === 'Enter' && CAMPOS[i + 1]) {
            e.preventDefault();
            enfocar(CAMPOS[i + 1].nombre);
        }
    };

    return (
        <Tarjeta>
            <form ref={formulario} onSubmit={enviar} noValidate>
                <h2 className="text-2xl font-bold">Agregar un ítem</h2>
                <div className="mt-4 grid gap-4 sm:grid-cols-3">
                    {CAMPOS.map(({ nombre, etiqueta, ancho = '', ayuda, ...props }, i) => (
                        <div key={nombre} className={`min-w-0 ${ancho}`}>
                            <InputLabel htmlFor={`nuevo-${nombre}`} value={etiqueta} />
                            <TextInput
                                {...props}
                                id={`nuevo-${nombre}`}
                                // Sin "name" ni "nombre": iPhone ofrece completar con un contacto.
                                name={nombre}
                                autoComplete="off"
                                enterKeyHint={CAMPOS[i + 1] ? 'next' : 'done'}
                                aria-invalid={!!errores[nombre]}
                                aria-describedby={ayuda && `ayuda-${nombre}`}
                                value={datos[nombre]}
                                onChange={(e) => setDatos({ ...datos, [nombre]: e.target.value })}
                                onKeyDown={tecla(i)}
                                className="mt-1 block h-14 w-full !text-xl"
                            />
                            {ayuda && (
                                <p id={`ayuda-${nombre}`} className="mt-1 text-texto-600">
                                    {ayuda}
                                </p>
                            )}
                            <InputError message={errores[nombre]} className="mt-1" />
                        </div>
                    ))}
                </div>
                <datalist id="unidades">
                    {unidades.map((u) => (
                        <option key={u} value={u} />
                    ))}
                </datalist>

                <InputError message={errores.general} className="mt-3" />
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
