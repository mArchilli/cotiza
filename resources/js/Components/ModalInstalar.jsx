import Modal from '@/Components/Modal';
import PasosIPhone from '@/Components/PasosIPhone';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import { esIOS, useInstalar } from '@/lib/instalar';
import { DialogTitle } from '@headlessui/react';

/** La misma ayuda de la tarjeta del inicio, desde el menú del usuario. */
export default function ModalInstalar({ show, onClose }) {
    const { puedeInstalar, instalar } = useInstalar();

    return (
        <Modal show={show} onClose={onClose} maxWidth="md" hoja>
            <div className="p-6">
                <DialogTitle className="font-titulo text-xl font-bold">
                    Instalar Cotizá
                </DialogTitle>

                <div className="mt-3">
                    {puedeInstalar ? (
                        <p>
                            Instalá Cotizá en tu celular para abrirla como una
                            app.
                        </p>
                    ) : esIOS ? (
                        <PasosIPhone />
                    ) : (
                        <>
                            <p>
                                Abrí el menú de tu navegador (los tres puntos) y
                                elegí “Instalar” o “Agregar a pantalla de
                                inicio”.
                            </p>
                            <p className="mt-3">
                                Si ya la instalaste, buscá el ícono de Cotizá en
                                tu pantalla.
                            </p>
                        </>
                    )}
                </div>

                <div className="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-end">
                    <SecondaryButton onClick={onClose}>Cerrar</SecondaryButton>
                    {puedeInstalar && (
                        <PrimaryButton
                            type="button"
                            onClick={() => instalar().then(onClose)}
                        >
                            Instalar Cotizá
                        </PrimaryButton>
                    )}
                </div>
            </div>
        </Modal>
    );
}
