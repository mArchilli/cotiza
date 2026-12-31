import AreaTexto from '@/Components/AreaTexto';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';

export const vacio = {
    name: '',
    email: '',
    empresa: '',
    telefono: '',
    notas_internas: '',
};

const campos = [
    { nombre: 'name', etiqueta: 'Nombre', required: true },
    { nombre: 'email', etiqueta: 'Correo', type: 'email', required: true },
    { nombre: 'empresa', etiqueta: 'Empresa (opcional)' },
    { nombre: 'telefono', etiqueta: 'Teléfono (opcional)', type: 'tel' },
];

export default function Campos({ data, setData, errors }) {
    return (
        <>
            {campos.map(({ nombre, etiqueta, ...resto }) => (
                <div key={nombre}>
                    <InputLabel htmlFor={nombre} value={etiqueta} />
                    <TextInput
                        id={nombre}
                        value={data[nombre]}
                        onChange={(e) => setData(nombre, e.target.value)}
                        className="mt-1 block w-full"
                        autoComplete="off"
                        {...resto}
                    />
                    <InputError message={errors[nombre]} className="mt-2" />
                </div>
            ))}

            <div>
                <InputLabel
                    htmlFor="notas_internas"
                    value="Notas internas (solo las ves vos)"
                />
                <AreaTexto
                    id="notas_internas"
                    value={data.notas_internas}
                    onChange={(e) => setData('notas_internas', e.target.value)}
                    className="mt-1 block w-full"
                />
                <InputError message={errors.notas_internas} className="mt-2" />
            </div>
        </>
    );
}
