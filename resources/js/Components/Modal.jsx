import { Dialog, DialogPanel } from '@headlessui/react';
import { AnimatePresence, motion } from 'framer-motion';

const anchos = {
    sm: 'sm:max-w-sm',
    md: 'sm:max-w-md',
    lg: 'sm:max-w-lg',
    xl: 'sm:max-w-xl',
    '2xl': 'sm:max-w-2xl',
};

export default function Modal({
    children,
    show = false,
    maxWidth = '2xl',
    closeable = true,
    // En celular sube desde abajo, como una hoja.
    hoja = false,
    onClose = () => {},
}) {
    const close = () => {
        if (closeable) {
            onClose();
        }
    };

    return (
        <AnimatePresence>
            {show && (
                <Dialog static open onClose={close} className="relative z-50">
                    <motion.div
                        aria-hidden="true"
                        className="fixed inset-0 bg-texto-950/60"
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={{ opacity: 0 }}
                        transition={{ duration: 0.2 }}
                    />

                    <div
                        className={`fixed inset-0 flex justify-center overflow-y-auto ${hoja ? 'pt-4 sm:p-4' : 'p-4'}`}
                    >
                        {/* La animación va adentro: DialogPanel tiene su propia prop "transition". */}
                        <DialogPanel
                            className={`h-fit w-full ${hoja ? 'mt-auto sm:my-auto' : 'my-auto'} ${anchos[maxWidth]}`}
                        >
                            <motion.div
                                initial={{ opacity: 0, y: hoja ? 64 : 12 }}
                                animate={{ opacity: 1, y: 0 }}
                                exit={{ opacity: 0, y: hoja ? 64 : 12 }}
                                transition={{ duration: 0.2 }}
                                className={`overflow-hidden bg-superficie-50 shadow-xl ${hoja ? 'rounded-t-2xl sm:rounded-xl' : 'rounded-xl'}`}
                            >
                                {children}
                            </motion.div>
                        </DialogPanel>
                    </div>
                </Dialog>
            )}
        </AnimatePresence>
    );
}
