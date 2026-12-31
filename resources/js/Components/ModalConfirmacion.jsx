import Modal from './Modal';
import SecondaryButton from './SecondaryButton';

export default function ModalConfirmacion({
    show,
    titulo,
    onClose,
    boton,
    volver = 'No, volver',
    children,
}) {
    return (
        <Modal show={show} onClose={onClose} maxWidth="md">
            <div className="p-6">
                <h2 className="text-xl font-bold">{titulo}</h2>

                <div className="mt-3 space-y-3 text-base text-texto-800">
                    {children}
                </div>

                <div className="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:flex-wrap sm:justify-end">
                    <SecondaryButton onClick={onClose}>{volver}</SecondaryButton>
                    {boton}
                </div>
            </div>
        </Modal>
    );
}
