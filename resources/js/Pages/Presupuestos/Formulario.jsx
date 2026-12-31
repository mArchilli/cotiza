import CampoFecha from '@/Components/CampoFecha';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import { hoyISO } from '@/lib/formato';

const campos = [
    { nombre: 'escuela', etiqueta: 'Escuela', ancho: true },
    { nombre: 'localidad', etiqueta: 'Localidad' },
    { nombre: 'fecha', etiqueta: 'Fecha', type: 'date' },
];

/** Para un presupuesto nuevo, la fecha arranca en hoy. */
export const valoresDe = (presupuesto = {}) => ({
    escuela: presupuesto.escuela ?? '',
    localidad: presupuesto.localidad ?? '',
    fecha: presupuesto.fecha ?? hoyISO(),
});

function Campo({ campo, ...props }) {
    const Control = campo === 'date' ? CampoFecha : TextInput;

    return <Control {...props} />;
}

export default function Formulario({ data, setData, errors }) {
    return (
        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
            {campos.map(({ nombre, etiqueta, ancho, type }) => (
                <div
                    key={nombre}
                    className={`min-w-0 ${ancho ? 'sm:col-span-2' : ''}`}
                >
                    <InputLabel htmlFor={nombre} value={etiqueta} />
                    <Campo
                        campo={type}
                        id={nombre}
                        value={data[nombre]}
                        onChange={(e) => setData(nombre, e.target.value)}
                        className="mt-1 block w-full"
                        required
                    />
                    <InputError message={errors[nombre]} className="mt-2" />
                </div>
            ))}
        </div>
    );
}
