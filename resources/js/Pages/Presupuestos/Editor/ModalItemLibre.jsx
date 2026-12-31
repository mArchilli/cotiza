import AreaTexto from '@/Components/AreaTexto';
import CampoDinero from '@/Components/CampoDinero';
import CampoNumero from '@/Components/CampoNumero';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import Select from '@/Components/Select';
import TextInput from '@/Components/TextInput';
import { SIN_GUARDAR } from '@/lib/conexion';
import { normalizarNumero } from '@/lib/formato';
import { useState } from 'react';
import { MODOS } from '../modos';
import { mensajeDe } from './useGuardado';

const vacio = {
    designacion: '',
    unidad: '',
    rubro_id: '',
    cantidad: '',
    modo_precio: 'unitario_manual',
    precio_unitario_manual: '',
    total_manual: '',
};

const TITULOS = ['¿Qué ítem es?', '¿Cuánto es?', '¿Cuánto cuesta?'];

// En qué paso está cada campo, para volver ahí si el servidor lo rechaza.
const PASO_DE = { designacion: 0, unidad: 0, cantidad: 1, rubro_id: 1 };

export default function ModalItemLibre({
    show,
    onClose,
    onAgregar,
    rubros,
    unidades,
}) {
    const [datos, setDatos] = useState(vacio);
    const [paso, setPaso] = useState(0);
    const [errores, setErrores] = useState({});
    const [enviando, setEnviando] = useState(false);
    const directo = datos.modo_precio === 'total_manual';
    const precio = directo ? 'total_manual' : 'precio_unitario_manual';
    const ultimo = paso === TITULOS.length - 1;

    const poner = (campo) => (e) =>
        setDatos({ ...datos, [campo]: e.target.value });

    const enviar = async (e) => {
        e.preventDefault();
        setErrores({});

        // Enter o "Siguiente": se controla lo del paso antes de avanzar.
        if (paso === 0 && !datos.designacion.trim()) {
            return setErrores({ designacion: 'Falta el nombre. Escribí qué es el ítem.' });
        }
        if (!ultimo) return setPaso(paso + 1);
        if (!datos[precio].trim()) {
            return setErrores({ [precio]: 'Falta el precio. Escribilo y tocá “Agregar”.' });
        }

        setEnviando(true);

        try {
            await onAgregar({
                ...datos,
                cantidad: normalizarNumero(datos.cantidad),
                [precio]: normalizarNumero(datos[precio]),
            });
            setDatos(vacio);
            setPaso(0);
            onClose();
        } catch (error) {
            const { status, data } = error.response ?? {};

            if (status === 422) {
                const nuevos = Object.fromEntries(
                    Object.entries(data.errors).map(([k, v]) => [k, v[0]]),
                );
                setErrores(nuevos);
                setPaso(PASO_DE[Object.keys(nuevos)[0]] ?? 2);
            } else {
                setErrores({ general: mensajeDe(error) });
            }
        } finally {
            setEnviando(false);
        }
    };

    const campo = (nombre, etiqueta, control) => (
        <div>
            <InputLabel htmlFor={`libre-${nombre}`} value={etiqueta} />
            {control({
                id: `libre-${nombre}`,
                value: datos[nombre],
                onChange: poner(nombre),
                className: 'mt-1 block w-full',
            })}
            <InputError message={errores[nombre]} className="mt-1" />
        </div>
    );

    return (
        <Modal show={show} onClose={onClose} maxWidth="lg" hoja>
            <form onSubmit={enviar} noValidate className="space-y-4 p-4 sm:p-6">
                <div>
                    <p className="font-bold text-texto-600">
                        Paso {paso + 1} de {TITULOS.length}
                    </p>
                    <h2 className="text-xl font-bold" aria-live="polite">
                        {TITULOS[paso]}
                    </h2>
                </div>

                {paso === 0 && (
                    <>
                        {campo('designacion', 'Nombre del ítem', (props) => (
                            <AreaTexto {...props} rows={3} autoFocus />
                        ))}
                        {campo('unidad', 'Unidad (por ejemplo m2, u o gl)', (props) => (
                            <TextInput {...props} list="unidades" maxLength={20} />
                        ))}
                        <datalist id="unidades">
                            {unidades.map((u) => (
                                <option key={u} value={u} />
                            ))}
                        </datalist>
                    </>
                )}

                {paso === 1 && (
                    <>
                        {campo('cantidad', 'Cantidad', (props) => (
                            <CampoNumero
                                {...props}
                                onChange={(texto) => setDatos({ ...datos, cantidad: texto })}
                                enterKeyHint="next"
                                autoFocus
                            />
                        ))}
                        {campo('rubro_id', 'Rubro (si no sabés, dejá “Otros”)', (props) => (
                            <Select {...props}>
                                <option value="">Otros</option>
                                {rubros.map((r) => (
                                    <option key={r.id} value={r.id}>
                                        {r.numero} · {r.nombre}
                                    </option>
                                ))}
                            </Select>
                        ))}
                    </>
                )}

                {ultimo && (
                    <>
                        <fieldset className="space-y-3">
                            <legend className="sr-only">Cómo ponerle precio</legend>
                            {['unitario_manual', 'total_manual'].map((clave) => (
                                <label
                                    key={clave}
                                    className={`flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border-2 p-4 ${datos.modo_precio === clave ? 'border-primario-700 bg-primario-50' : 'border-superficie-400'}`}
                                >
                                    <input
                                        type="radio"
                                        name="modo_precio"
                                        value={clave}
                                        checked={datos.modo_precio === clave}
                                        onChange={poner('modo_precio')}
                                        className="h-6 w-6 shrink-0 accent-primario-700"
                                    />
                                    <span className="text-lg font-bold">
                                        {MODOS[clave]}
                                    </span>
                                </label>
                            ))}
                        </fieldset>
                        {campo(precio, `${MODOS[datos.modo_precio]}, en pesos`, (props) => (
                            <CampoDinero
                                {...props}
                                onChange={(texto) => setDatos({ ...datos, [precio]: texto })}
                            />
                        ))}
                    </>
                )}

                <InputError message={errores.general ?? errores.modo_precio} />

                <div className="flex flex-col-reverse gap-3 sm:flex-row sm:flex-wrap sm:justify-end">
                    <SecondaryButton onClick={onClose}>Cancelar</SecondaryButton>
                    {paso > 0 && (
                        <SecondaryButton onClick={() => setPaso(paso - 1)}>
                            Volver un paso
                        </SecondaryButton>
                    )}
                    <PrimaryButton disabled={enviando}>
                        {!ultimo
                            ? 'Siguiente'
                            : errores.general === SIN_GUARDAR
                              ? 'Probar de nuevo'
                              : 'Agregar'}
                    </PrimaryButton>
                </div>
            </form>
        </Modal>
    );
}
