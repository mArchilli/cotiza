import CampoFecha from '@/Components/CampoFecha';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import { hoyISO } from '@/lib/formato';

const campos = [
    { nombre: 'escuela', etiqueta: 'Escuela', ancho: true },
    { nombre: 'localidad', etiqueta: 'Localidad' },
    { nombre: 'fecha', etiqueta: 'Fecha', type: 'date' },
    {
        nombre: 'direccion_establecimiento',
        etiqueta: 'Dirección del establecimiento (opcional)',
        ayuda: 'Por ejemplo: Calle 12 N° 345, entre 50 y 51',
        opcional: true,
        maxLength: 255,
        ancho: true,
    },
    {
        nombre: 'plazo_obra',
        etiqueta: 'Plazo de obra (opcional)',
        ayuda: 'Por ejemplo: 120 días corridos',
        opcional: true,
        maxLength: 100,
        ancho: true,
    },
];

/** Para un presupuesto nuevo, la fecha arranca en hoy. */
export const valoresDe = (presupuesto = {}) => ({
    escuela: presupuesto.escuela ?? '',
    localidad: presupuesto.localidad ?? '',
    fecha: presupuesto.fecha ?? hoyISO(),
    direccion_establecimiento: presupuesto.direccion_establecimiento ?? '',
    plazo_obra: presupuesto.plazo_obra ?? '',
});

function Campo({ campo, ...props }) {
    const Control = campo === 'date' ? CampoFecha : TextInput;

    return <Control {...props} />;
}

export default function Formulario({ data, setData, errors }) {
    return (
        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
            {campos.map(({ nombre, etiqueta, ancho, type, ayuda, opcional, maxLength }) => (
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
                        required={!opcional}
                        maxLength={maxLength}
                        {...(ayuda && {
                            autoComplete: 'off',
                            'aria-describedby': `${nombre}-ayuda`,
                        })}
                    />
                    {ayuda && (
                        <p id={`${nombre}-ayuda`} className="mt-1 text-texto-600">
                            {ayuda}
                        </p>
                    )}
                    <InputError message={errors[nombre]} className="mt-2" />
                </div>
            ))}
        </div>
    );
}
