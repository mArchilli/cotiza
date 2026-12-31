import AreaTexto from '@/Components/AreaTexto';
import CampoColorPdf from '@/Components/CampoColorPdf';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';

export const vacio = {
    name: '',
    email: '',
    empresa: '',
    color_pdf: '',
    telefono: '',
    notas_internas: '',
};

const campos = [
    { nombre: 'name', etiqueta: 'Nombre', required: true },
    { nombre: 'email', etiqueta: 'Correo', type: 'email', required: true },
    {
        nombre: 'empresa',
        etiqueta: 'Nombre de la empresa',
        ayuda: 'Es el nombre que aparece arriba en sus presupuestos y PDF',
    },
    { nombre: 'telefono', etiqueta: 'Teléfono (opcional)', type: 'tel' },
];

export default function Campos({ data, setData, errors, coloresPdf }) {
    return (
        <>
            {campos.map(({ nombre, etiqueta, ayuda, ...resto }) => (
                <div key={nombre}>
                    <InputLabel htmlFor={nombre} value={etiqueta} />
                    <TextInput
                        id={nombre}
                        value={data[nombre]}
                        onChange={(e) => setData(nombre, e.target.value)}
                        className="mt-1 block w-full"
                        autoComplete="off"
                        aria-describedby={ayuda ? `${nombre}-ayuda` : undefined}
                        {...resto}
                    />
                    {ayuda && (
                        <p id={`${nombre}-ayuda`} className="mt-1 text-texto-600">
                            {ayuda}
                        </p>
                    )}
                    <InputError message={errors[nombre]} className="mt-2" />
                </div>
            ))}

            <CampoColorPdf
                valor={data.color_pdf}
                onElegir={(color) => setData('color_pdf', color)}
                colores={coloresPdf}
                emisor={data.empresa || data.name}
                error={errors.color_pdf}
            />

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
