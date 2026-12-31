import AreaTexto from '@/Components/AreaTexto';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import Select from '@/Components/Select';
import TextInput from '@/Components/TextInput';
import axios from 'axios';
import { useState } from 'react';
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

export default function ModalItemLibre({
    show,
    onClose,
    onAgregar,
    rubros,
    unidades,
}) {
    const [datos, setDatos] = useState(vacio);
    const [errores, setErrores] = useState({});
    const [enviando, setEnviando] = useState(false);
    const directo = datos.modo_precio === 'total_manual';
    const precio = directo ? 'total_manual' : 'precio_unitario_manual';

    const poner = (campo) => (e) =>
        setDatos({ ...datos, [campo]: e.target.value });

    const enviar = async (e) => {
        e.preventDefault();
        setEnviando(true);
        setErrores({});

        try {
            await onAgregar(datos);
            setDatos(vacio);
            onClose();
        } catch (error) {
            const { status, data } = error.response ?? {};
            setErrores(
                status === 422
                    ? Object.fromEntries(
                          Object.entries(data.errors).map(([k, v]) => [k, v[0]]),
                      )
                    : { general: mensajeDe(error) },
            );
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
        <Modal show={show} onClose={onClose} maxWidth="lg">
            <form
                onSubmit={enviar}
                className="max-h-[85vh] space-y-4 overflow-y-auto p-6"
            >
                <h2 className="text-lg font-semibold">Agregar ítem libre</h2>

                {campo('designacion', 'Designación', (props) => (
                    <AreaTexto {...props} rows={2} required />
                ))}

                <div className="grid gap-4 sm:grid-cols-2">
                    {campo('unidad', 'Unidad (elegí o escribí otra)', (props) => (
                        <TextInput {...props} list="unidades" maxLength={20} />
                    ))}
                    <datalist id="unidades">
                        {unidades.map((u) => (
                            <option key={u} value={u} />
                        ))}
                    </datalist>
                    {campo('rubro_id', 'Rubro', (props) => (
                        <Select {...props}>
                            <option value="">Otros</option>
                            {rubros.map((r) => (
                                <option key={r.id} value={r.id}>
                                    {r.numero} · {r.nombre}
                                </option>
                            ))}
                        </Select>
                    ))}
                    {campo(
                        'cantidad',
                        directo ? 'Cantidad (opcional)' : 'Cantidad',
                        (props) => (
                            <TextInput {...props} inputMode="decimal" />
                        ),
                    )}
                    {campo('modo_precio', 'Modo de precio', (props) => (
                        <Select {...props}>
                            <option value="unitario_manual">
                                Precio unitario propio
                            </option>
                            <option value="total_manual">
                                Precio final directo
                            </option>
                        </Select>
                    ))}
                </div>

                {campo(
                    precio,
                    directo ? 'Precio final' : 'Precio unitario',
                    (props) => (
                        <TextInput {...props} inputMode="decimal" required />
                    ),
                )}

                <InputError message={errores.general} />

                <div className="flex flex-wrap justify-end gap-3">
                    <SecondaryButton onClick={onClose}>Cancelar</SecondaryButton>
                    <PrimaryButton disabled={enviando}>Agregar</PrimaryButton>
                </div>
            </form>
        </Modal>
    );
}
