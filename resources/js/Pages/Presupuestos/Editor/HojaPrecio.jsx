import CampoDinero from '@/Components/CampoDinero';
import InputError from '@/Components/InputError';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import { SIN_GUARDAR } from '@/lib/conexion';
import { formatNumero, formatPesos, normalizarNumero, parseNumeroAR } from '@/lib/formato';
import { useState } from 'react';
import { MODOS } from '../modos';
import { problema } from './numeros';
import { mensajeDe } from './useGuardado';

// Lo que se escribe en cada forma: el nombre que espera el servidor.
const CAMPOS = {
    unitario_manual: 'precio_unitario_manual',
    total_manual: 'total_manual',
};

const escrito = (numero) => (numero === null ? '' : formatNumero(numero, 2));

function Formulario({ item, onGuardar, onClose }) {
    const [modo, setModo] = useState(item.modo);
    const [iniciales] = useState(() => ({
        unitario_manual: escrito(item.precioManual),
        total_manual: escrito(item.totalManual),
    }));
    const [valores, setValores] = useState(iniciales);
    const [error, setError] = useState(null);
    const [guardando, setGuardando] = useState(false);

    const opciones = [
        ...(item.codigo !== null
            ? [
                  [
                      'preciario',
                      item.precioPreciario === null
                          ? 'Este ítem no está en la lista.'
                          : `${formatPesos(item.precioPreciario)} por ${item.unidad ?? 'unidad'}`,
                  ],
              ]
            : []),
        ['unitario_manual', 'Se multiplica por la cantidad.'],
        ['total_manual', 'Un solo importe, sin hacer cuentas.'],
    ];

    const listo = async (e) => {
        e.preventDefault();
        const campo = CAMPOS[modo];
        const texto = campo ? valores[modo] : '';
        const mal =
            campo &&
            (texto.trim() === ''
                ? 'Falta el precio. Escribilo y tocá “Listo”.'
                : problema(texto, 2));

        if (mal) return setError(mal);

        setGuardando(true);

        try {
            // Sin tocarlo no se manda: se ve redondeado y el guardado puede tener más decimales.
            const cambio = campo && texto !== iniciales[modo];
            await onGuardar({ modo_precio: modo, ...(cambio && { [campo]: normalizarNumero(texto) }) });
            onClose();
        } catch (fallo) {
            setError(mensajeDe(fallo));
            setGuardando(false);
        }
    };

    return (
        <form onSubmit={listo} className="space-y-4 p-4 sm:p-6">
            <div>
                <h2 className="text-xl font-bold">Cambiar precio</h2>
                <p className="mt-1 break-words text-base">{item.designacion}</p>
            </div>

            <fieldset className="space-y-3">
                <legend className="sr-only">Cómo ponerle precio</legend>
                {opciones.map(([clave, ayuda]) => {
                    const elegido = modo === clave;
                    const sinLista = clave === 'preciario' && item.precioPreciario === null;

                    return (
                        <div
                            key={clave}
                            className={`rounded-xl border-2 ${elegido ? 'border-primario-700 bg-primario-50' : 'border-superficie-400'}`}
                        >
                            <label
                                className={`flex min-h-12 items-center gap-3 p-4 ${sinLista ? '' : 'cursor-pointer'}`}
                            >
                                <input
                                    type="radio"
                                    name="modo"
                                    value={clave}
                                    checked={elegido}
                                    disabled={sinLista}
                                    onChange={() => {
                                        setModo(clave);
                                        setError(null);
                                    }}
                                    className="h-6 w-6 shrink-0 accent-primario-700"
                                />
                                <span className="min-w-0">
                                    <span className="block text-lg font-bold">
                                        {MODOS[clave]}
                                    </span>
                                    <span className="block break-words text-base text-texto-700">
                                        {ayuda}
                                    </span>
                                </span>
                            </label>
                            {elegido && CAMPOS[clave] && (
                                <div className="px-4 pb-4">
                                    <CampoDinero
                                        aria-label={MODOS[clave]}
                                        aria-invalid={!!error}
                                        placeholder="Escribí el precio en pesos"
                                        value={valores[clave]}
                                        onChange={(texto) => {
                                            setValores({ ...valores, [clave]: texto });
                                            setError(null);
                                        }}
                                        onBlur={() => {
                                            const numero = parseNumeroAR(valores[clave]);
                                            if (numero !== null && !numero.startsWith('-')) {
                                                setValores({ ...valores, [clave]: formatNumero(numero, 2) });
                                            }
                                        }}
                                        className="block h-14 w-full text-right !text-2xl tabular-nums"
                                    />
                                </div>
                            )}
                        </div>
                    );
                })}
            </fieldset>

            <InputError message={error} />

            <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <SecondaryButton onClick={onClose}>Volver sin cambiar</SecondaryButton>
                <PrimaryButton disabled={guardando}>
                    {error === SIN_GUARDAR ? 'Probar de nuevo' : 'Listo'}
                </PrimaryButton>
            </div>
        </form>
    );
}

export default function HojaPrecio({ show, item, onGuardar, onClose }) {
    return (
        <Modal show={show} onClose={onClose} maxWidth="lg" hoja>
            <Formulario item={item} onGuardar={onGuardar} onClose={onClose} />
        </Modal>
    );
}
