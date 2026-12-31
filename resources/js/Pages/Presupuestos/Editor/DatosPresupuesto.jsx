import Tarjeta from '@/Components/Tarjeta';
import { formatDia } from '@/lib/formato';
import { Link } from '@inertiajs/react';

/** Los datos del encabezado, arriba de la ficha. */
export default function DatosPresupuesto({ presupuesto, children }) {
    return (
        <Tarjeta>
            <dl className="grid gap-4 sm:grid-cols-3">
                {[
                    ['Escuela', presupuesto.escuela],
                    ['Localidad', presupuesto.localidad],
                    ['Fecha', formatDia(presupuesto.fecha)],
                    // Los opcionales, solo si están cargados.
                    ...[
                        [
                            'Dirección del establecimiento',
                            presupuesto.direccion_establecimiento,
                        ],
                        ['Plazo de obra', presupuesto.plazo_obra],
                    ].filter(([, valor]) => valor),
                ].map(([nombre, valor]) => (
                    <div key={nombre} className="min-w-0">
                        <dt className="text-texto-600">{nombre}</dt>
                        <dd className="break-words text-lg font-bold">
                            {valor || '—'}
                        </dd>
                    </div>
                ))}
            </dl>
            <Link
                href={route('presupuestos.edit', presupuesto.id)}
                className="enlace mt-2"
            >
                Editar datos
            </Link>
            {children}
        </Tarjeta>
    );
}
