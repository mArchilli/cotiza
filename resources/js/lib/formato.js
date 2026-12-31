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

const MESES = [
    'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
    'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
];

/**
 * Mes base a partir de "AAAA-MM-DD". No usa Date para no correr el día por la
 * zona horaria.
 *
 * formatMes('2026-09-01'); // "septiembre 2026"
 */
export function formatMes(fecha) {
    const [anio, mes] = fecha.split('-');

    return `${MESES[Number(mes) - 1]} ${anio}`;
}

/** Fecha y hora locales a partir de una fecha ISO. */
export function formatFecha(iso) {
    return new Intl.DateTimeFormat('es-AR', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(new Date(iso));
}
