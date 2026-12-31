import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';

/** Lo que conviene mirar antes de terminar, con el campo al que lleva cada caso. */
export function problemasDe(rubros, exigeCantidad = false) {
    return rubros
        .flatMap((rubro) => rubro.items)
        .flatMap((item) => {
            const motivos = [];
            // A mano la cantidad siempre hace falta; en el resto, no con precio total.
            const sinCantidad =
                (exigeCantidad || item.modo !== 'total_manual') && !Number(item.cantidad);
            const enCero = !Number(item.importe);

            if (item.revisarPrecio) motivos.push('Hay que revisar el precio');
            if (sinCantidad) motivos.push('Falta la cantidad');
            else if (enCero) motivos.push('El importe es $ 0');

            if (motivos.length === 0) return [];

            return [{ item, motivos, campo: sinCantidad ? 'cantidad' : 'precio' }];
        });
}

export default function ModalTerminar({
    show,
    problemas,
    vacio,
    sinGuardar,
    onIr,
    onSeguir,
    onClose,
}) {
    return (
        <Modal show={show} onClose={onClose} maxWidth="lg">
            <div className="p-4 sm:p-6">
                <h2 className="text-xl font-bold">
                    {problemas.length > 0
                        ? 'Antes de terminar, revisá estos ítems'
                        : 'Antes de terminar'}
                </h2>

                {sinGuardar && (
                    <p className="mt-3 rounded-lg bg-peligro-100 px-4 py-3 font-bold text-peligro-800">
                        Hay un cambio que no se pudo guardar. Tocá “Volver” y
                        probá de nuevo.
                    </p>
                )}
                {vacio && (
                    <p className="mt-3">Este presupuesto todavía no tiene ítems.</p>
                )}

                <ul className="mt-3 divide-y divide-superficie-300">
                    {problemas.map(({ item, motivos, campo }) => (
                        <li
                            key={item.id}
                            className="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div className="min-w-0">
                                <p className="break-words font-bold">
                                    {item.designacion}
                                </p>
                                <p className="text-alerta-800">{motivos.join('. ')}</p>
                            </div>
                            <SecondaryButton
                                className="shrink-0"
                                onClick={() => onIr(item.id, campo)}
                            >
                                Ir al ítem
                            </SecondaryButton>
                        </li>
                    ))}
                </ul>

                <div className="mt-4 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <SecondaryButton onClick={onClose}>Volver</SecondaryButton>
                    <PrimaryButton type="button" onClick={onSeguir}>
                        Terminar igual
                    </PrimaryButton>
                </div>
            </div>
        </Modal>
    );
}
