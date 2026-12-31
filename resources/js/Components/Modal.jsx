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

                    <div className="fixed inset-0 flex justify-center overflow-y-auto p-4">
                        {/* La animación va adentro: DialogPanel tiene su propia prop "transition". */}
                        <DialogPanel
                            className={`my-auto h-fit w-full ${anchos[maxWidth]}`}
                        >
                            <motion.div
                                initial={{ opacity: 0, y: 12, scale: 0.97 }}
                                animate={{ opacity: 1, y: 0, scale: 1 }}
                                exit={{ opacity: 0, y: 12, scale: 0.97 }}
                                transition={{ duration: 0.2 }}
                                className="overflow-hidden rounded-xl bg-superficie-50 shadow-xl"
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
