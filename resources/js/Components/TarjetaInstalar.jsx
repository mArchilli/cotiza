import PasosIPhone from '@/Components/PasosIPhone';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import Tarjeta from '@/Components/Tarjeta';
import { esIOS, useInstalar } from '@/lib/instalar';
import { motion } from 'framer-motion';

/** Invitación a instalar la app, en el inicio. "Ahora no" la oculta 30 días. */
export default function TarjetaInstalar({ className = '' }) {
    const { instalada, puedeInstalar, instalar, pospuesto, posponer } =
        useInstalar();

    // Ya instalada, pospuesta o en un navegador que no puede: no se muestra.
    if (instalada || pospuesto || (!puedeInstalar && !esIOS)) return null;

    return (
        <motion.section
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.2 }}
            aria-labelledby="titulo-instalar"
            className={className}
        >
            <Tarjeta>
                <h2 id="titulo-instalar" className="text-xl font-bold">
                    Instalá Cotizá en tu celular para abrirla como una app
                </h2>

                {!puedeInstalar && (
                    <div className="mt-4">
                        <PasosIPhone />
                    </div>
                )}

                <div className="mt-5 flex flex-col gap-3 sm:flex-row">
                    {puedeInstalar && (
                        <PrimaryButton
                            type="button"
                            onClick={instalar}
                            className="min-h-14 !text-lg"
                        >
                            Instalar Cotizá
                        </PrimaryButton>
                    )}
                    <SecondaryButton onClick={posponer}>Ahora no</SecondaryButton>
                </div>
            </Tarjeta>
        </motion.section>
    );
}
