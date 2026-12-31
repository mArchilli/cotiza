import { motion } from 'framer-motion';

/**
 * Entrada de cada página: fade y leve desplazamiento. Los layouts se vuelven a
 * montar al cambiar de página, así que alcanza con animar el montaje.
 */
export default function TransicionPagina({ className = '', children }) {
    return (
        <motion.div
            className={className}
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.2, ease: 'easeOut' }}
        >
            {children}
        </motion.div>
    );
}
