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

/**
 * Número escrito a mano: "1.234,56", "1234,56" o "1234.56". Devuelve un string con
 * punto decimal, o null si no se entiende. Mismas reglas que App\Support\NumeroAR.
 *
 * parseNumeroAR('1.500');    // "1500"
 * parseNumeroAR('12.5');     // "12.5"
 * parseNumeroAR('1.234,56'); // "1234.56"
 */
export function parseNumeroAR(texto) {
    let limpio = String(texto).replace(/[\s$]+/g, '');
    const signo = limpio.startsWith('-') ? '-' : '';
    limpio = limpio.slice(signo.length);

    if (limpio.includes(',')) {
        // Con coma decimal, los puntos solo pueden separar miles.
        if (!/^((\d+|\d{1,3}(\.\d{3})+),\d*|,\d+)$/.test(limpio)) return null;
        limpio = limpio.replace(/\./g, '').replace(',', '.');
    } else if (/^[1-9]\d{0,2}(\.\d{3})+$/.test(limpio)) {
        limpio = limpio.replace(/\./g, '');
    } else if (!/^(\d+(\.\d*)?|\.\d+)$/.test(limpio)) {
        return null;
    }

    if (limpio.startsWith('.')) limpio = `0${limpio}`;

    return signo + limpio.replace(/\.$/, '');
}

/** Cantidad o precio para leer y editar: hasta 4 decimales, sin ceros de más. */
export function formatCantidad(valor) {
    if (valor === null || valor === undefined || valor === '') return '';

    return new Intl.NumberFormat('es-AR', {
        maximumFractionDigits: 4,
    }).format(valor);
}

/** "2026-10-05" → "05/10/2026", sin pasar por Date. */
export function formatDia(fecha) {
    return fecha.split('-').reverse().join('/');
}

const DIAS = [
    'domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado',
];

/**
 * "2026-12-31" → "jueves 31 de diciembre de 2026". Devuelve '' si la fecha está
 * incompleta (mientras se escribe el año, por ejemplo).
 */
export function formatDiaLargo(fecha) {
    const partes = /^(\d{4})-(\d{2})-(\d{2})$/.exec(fecha ?? '');
    if (!partes || Number(partes[1]) < 1900) return '';

    const [anio, mes, dia] = partes.slice(1).map(Number);
    // En UTC de punta a punta: la zona horaria no corre el día.
    const semana = new Date(Date.UTC(anio, mes - 1, dia)).getUTCDay();

    return `${DIAS[semana]} ${dia} de ${MESES[mes - 1]} de ${anio}`;
}

/** La fecha de hoy según el dispositivo, como "AAAA-MM-DD". */
export function hoyISO() {
    const hoy = new Date();
    const dos = (n) => String(n).padStart(2, '0');

    return `${hoy.getFullYear()}-${dos(hoy.getMonth() + 1)}-${dos(hoy.getDate())}`;
}

/*
 * Los campos de dinero y cantidad (Components/CampoNumero.jsx) muestran el
 * número con puntos de miles mientras se escribe y lo mandan normalizado.
 */
const conMiles = (entero) => entero.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

/**
 * Qué queda en el campo después de una edición. `anterior` es lo que había,
 * `nuevo` lo que dejó el navegador, `cursor` dónde quedó y `haciaAdelante` si
 * se borró con "Suprimir". Devuelve { texto, cursor }.
 *
 * Los puntos de miles los pone el campo: un punto escrito es la coma decimal.
 * Lo que no se puede (otra coma, letras, decimales de más) deja todo como estaba.
 */
export function alEscribir(anterior, nuevo, cursor, decimales, haciaAdelante = false) {
    // Lo insertado termina en el cursor; lo que sigue ya estaba.
    let cola = nuevo.length - cursor;
    if (!anterior.endsWith(nuevo.slice(cursor))) cola = 0;

    const tope = Math.min(cursor, anterior.length - cola);
    let inicio = 0;
    while (inicio < tope && anterior[inicio] === nuevo[inicio]) inicio++;

    let insertado = nuevo.slice(inicio, nuevo.length - cola);
    let antes = nuevo.slice(0, inicio);
    let despues = nuevo.slice(nuevo.length - cola);
    const borrado = anterior.slice(inicio, anterior.length - cola);
    const igual = { texto: anterior, cursor: anterior.length - cola };

    if (insertado.length === 1) {
        if (!/[\d.,]/.test(insertado)) return igual;
        if (insertado === '.') insertado = ',';
    } else if (insertado) {
        // Pegado: "1.234,56", "1234,56" y "1234.56" son lo mismo.
        const pegado = parseNumeroAR(insertado);
        if (pegado === null || pegado.startsWith('-')) return igual;
        insertado = pegado.replace('.', ',');
    } else if (borrado === '.') {
        // Borrar solo un punto no haría nada: se va también el dígito de al lado.
        if (haciaAdelante) despues = despues.slice(1);
        else antes = antes.slice(0, -1);
    }

    const soloNumero = (texto) => texto.replace(/[^\d,]/g, '');
    let limpio = soloNumero(antes + insertado + despues);
    let lugar = soloNumero(antes + insertado).length;

    const partes = limpio.split(',');
    if (partes.length > 2 || (partes.length === 2 && decimales === 0)) return igual;

    let [entero, decimal] = partes;

    if (decimal !== undefined && decimal.length > decimales) {
        // Pegar "12,5000" en un campo de 2 vale; "12,555" no se redondea solo.
        if (/[^0]/.test(decimal.slice(decimales))) return igual;
        decimal = decimal.slice(0, decimales);
    }

    const ceros = entero.length - entero.replace(/^0+(?=\d)/, '').length;
    entero = entero.slice(ceros);
    lugar -= Math.min(ceros, lugar);

    if (entero === '' && decimal !== undefined) {
        entero = '0';
        if (lugar > 0) lugar++;
    }

    const texto = conMiles(entero) + (decimal === undefined ? '' : `,${decimal}`);

    // El cursor queda después de la misma cantidad de dígitos que antes.
    let posicion = 0;
    for (let vistos = 0; posicion < texto.length && vistos < lugar; posicion++) {
        if (texto[posicion] !== '.') vistos++;
    }

    return { texto, cursor: posicion };
}

/**
 * Lo escrito, como viaja al servidor: "1.250.000,50" → "1250000.50". Si no se
 * entiende, va como está para que el servidor lo rechace.
 */
export function normalizarNumero(texto) {
    const numero = parseNumeroAR(texto);

    if (numero === null) return texto;

    // "12.125" el servidor lo leería como doce mil ciento veinticinco: "12.1250".
    return /^-?[1-9]\d{0,2}\.\d{3}$/.test(numero) ? `${numero}0` : numero;
}
