import Modal from './Modal';
import SecondaryButton from './SecondaryButton';

export default function ModalConfirmacion({
    show,
    titulo,
    onClose,
    boton,
    children,
}) {
    return (
        <Modal show={show} onClose={onClose} maxWidth="md">
            <div className="p-6">
                <h2 className="text-lg font-semibold">{titulo}</h2>

                <div className="mt-3 space-y-3 text-sm text-texto-700">
                    {children}
                </div>

                <div className="mt-6 flex flex-wrap justify-end gap-3">
                    <SecondaryButton onClick={onClose}>Cancelar</SecondaryButton>
                    {boton}
                </div>
            </div>
        </Modal>
    );
}
