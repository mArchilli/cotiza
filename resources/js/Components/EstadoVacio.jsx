import Tarjeta from './Tarjeta';

export default function EstadoVacio({ titulo, descripcion }) {
    return (
        <Tarjeta>
            <h2 className="text-lg font-semibold">{titulo}</h2>

            <div className="mt-4 rounded-lg border-2 border-dashed border-superficie-400 px-4 py-10 text-center">
                <p className="font-semibold text-texto-800">
                    Todavía no hay nada
                </p>
                <p className="mt-1 text-sm text-texto-600">{descripcion}</p>
            </div>
        </Tarjeta>
    );
}
