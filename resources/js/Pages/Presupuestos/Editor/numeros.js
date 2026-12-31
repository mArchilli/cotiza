import { parseNumeroAR } from '@/lib/formato';

/** Mensaje si lo escrito no sirve como número; null si está bien o vacío. */
export function problema(texto, decimales) {
    if (texto.trim() === '') return null;

    const numero = parseNumeroAR(texto);

    if (numero === null) return 'Escribí solo números, por ejemplo 1.234,56.';
    if (numero.startsWith('-')) return 'No puede ser un número negativo. Borrá el signo menos.';
    if ((numero.split('.')[1] ?? '').replace(/0+$/, '').length > decimales) {
        return `Usá hasta ${decimales} números después de la coma.`;
    }

    return null;
}
