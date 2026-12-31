import { formatPesos } from '@/lib/formato';

/** Importe en pesos, con números tabulares y alineado a la derecha. */
export default function Importe({ valor, className = '' }) {
    return (
        <span
            className={`block whitespace-nowrap text-right tabular-nums ${className}`}
        >
            {formatPesos(valor)}
        </span>
    );
}
