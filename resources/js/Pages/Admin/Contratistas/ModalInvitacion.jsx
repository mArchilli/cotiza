import Aviso from '@/Components/Aviso';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { useRef, useState } from 'react';

export default function ModalInvitacion({ invitacion, onClose }) {
    // Se conserva la última para que el contenido no desaparezca al cerrar.
    const ultima = useRef(invitacion);
    if (invitacion) ultima.current = invitacion;

    const [copiado, setCopiado] = useState('');
    const campo = useRef(null);
    const datos = ultima.current;

    const copiar = async () => {
        try {
            await navigator.clipboard.writeText(datos.url);
            setCopiado('Enlace copiado.');
        } catch {
            campo.current.select();
            setCopiado('No se pudo copiar solo: ya está seleccionado.');
        }
    };

    return (
        <Modal show={!!invitacion} onClose={onClose} maxWidth="lg">
            {datos && (
                <div className="space-y-3 p-6">
                    <h2 className="text-lg font-semibold">
                        Invitación para {datos.nombre}
                    </h2>

                    {datos.enviado ? (
                        <p className="break-words text-sm text-texto-700">
                            La mandamos a {datos.email}. Si no llega, copiá el
                            enlace y pasáselo vos.
                        </p>
                    ) : (
                        <Aviso tipo="alerta">
                            No se pudo mandar el correo. Copiá el enlace y
                            pasáselo vos.
                        </Aviso>
                    )}

                    <TextInput
                        ref={campo}
                        readOnly
                        aria-label="Enlace de acceso"
                        value={datos.url}
                        onFocus={(e) => e.target.select()}
                        className="block w-full"
                    />
                    <p className="text-sm text-texto-600">
                        El enlace dura {datos.horas} horas, sirve una sola vez y
                        permite elegir la contraseña de esta cuenta: compartilo
                        solo con su dueño.
                    </p>
                    <p role="status" className="text-sm font-semibold">
                        {copiado}
                    </p>

                    <div className="flex flex-wrap justify-end gap-3 pt-2">
                        <SecondaryButton onClick={onClose}>
                            Cerrar
                        </SecondaryButton>
                        <PrimaryButton type="button" onClick={copiar}>
                            Copiar enlace de acceso
                        </PrimaryButton>
                    </div>
                </div>
            )}
        </Modal>
    );
}
