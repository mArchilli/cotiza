import TextInput from '@/Components/TextInput';
import { formatDiaLargo } from '@/lib/formato';

/**
 * El único campo de fecha de la app. El teléfono la muestra en su idioma, así
 * que abajo se escribe en palabras.
 */
export default function CampoFecha({ id, value, className = '', ...props }) {
    return (
        <div className="min-w-0">
            <TextInput
                {...props}
                id={id}
                type="date"
                value={value}
                aria-describedby={`${id}-en-palabras`}
                className={`block w-full min-w-0 ${className}`}
            />
            <p id={`${id}-en-palabras`} className="mt-1 text-texto-600">
                {formatDiaLargo(value)}
            </p>
        </div>
    );
}
