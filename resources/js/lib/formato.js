const pesos = new Intl.NumberFormat('es-AR', {
    style: 'currency',
    currency: 'ARS',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

/**
 * Importe en pesos argentinos.
 *
 * formatPesos(1234567.5); // "$ 1.234.567,50"
 * formatPesos(-80);       // "-$ 80,00"
 */
export function formatPesos(valor) {
    return pesos.format(valor);
}

/**
 * Cantidad con una cantidad fija de decimales (2 si no se indica).
 *
 * formatNumero(1500, 0);   // "1.500"
 * formatNumero(12.345, 2); // "12,35"
 */
export function formatNumero(valor, decimales = 2) {
    return new Intl.NumberFormat('es-AR', {
        minimumFractionDigits: decimales,
        maximumFractionDigits: decimales,
    }).format(valor);
}
