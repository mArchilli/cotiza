import { formatCantidad, formatDia, formatMes, formatNumero, formatPesos } from '@/lib/formato';

/*
 * El presupuesto tal como se entrega. Se ve en pantalla y se imprime (A4, ver
 * app.css): en el papel siempre sale la tabla, aunque se imprima desde el celular.
 * Los precios ya vienen con el ajuste repartido: acá no hay línea de ajuste.
 */

const precio = (valor) => (valor === null ? '—' : formatPesos(valor));
const cantidad = (valor) => (valor === null ? '—' : formatCantidad(valor));
const nombreRubro = (rubro) =>
    rubro.numero === null ? rubro.nombre : `${rubro.numero} · ${rubro.nombre}`;
const incidencia = (rubro) => `${formatNumero(rubro.incidencia)} % del total`;

const COLUMNAS = [
    ['Código', 'text-left'],
    ['Designación', 'text-left'],
    ['Unidad', 'text-left'],
    ['Cantidad', 'text-right'],
    ['Precio unitario', 'text-right'],
    ['Importe', 'text-right'],
];

function Fila({ item }) {
    return (
        <tr className="border-b border-superficie-300 align-top">
            <td className="py-2 pe-2 tabular-nums">{item.codigo || '—'}</td>
            <td className="break-words py-2 pe-2">{item.designacion}</td>
            <td className="py-2 pe-2">{item.unidad}</td>
            <td className="py-2 pe-2 text-right tabular-nums">
                {cantidad(item.cantidad)}
            </td>
            <td className="whitespace-nowrap py-2 pe-2 text-right tabular-nums">
                {precio(item.precioUnitario)}
            </td>
            <td className="whitespace-nowrap py-2 text-right font-bold tabular-nums">
                {formatPesos(item.importe)}
            </td>
        </tr>
    );
}

/**
 * Cada rubro va en hasta tres grupos para que, al imprimir, el título no quede
 * solo al pie de una hoja ni el subtotal solo arriba de la siguiente.
 */
function Rubro({ rubro }) {
    const titulo = (
        <tr className="border-b-2 border-superficie-400">
            <th
                colSpan={6}
                scope="colgroup"
                className="pb-1 pt-4 text-left font-titulo text-lg font-bold"
            >
                {nombreRubro(rubro)}
            </th>
        </tr>
    );
    const subtotal = (
        <tr className="border-b-2 border-superficie-400 font-bold">
            <td colSpan={5} className="py-2 pe-2 text-right">
                Subtotal del rubro · {incidencia(rubro)}
            </td>
            <td className="whitespace-nowrap py-2 text-right tabular-nums">
                {formatPesos(rubro.subtotal)}
            </td>
        </tr>
    );

    const [primero, ...resto] = rubro.items;
    const ultimo = resto.pop();

    return (
        <>
            <tbody className="break-inside-avoid">
                {titulo}
                <Fila item={primero} />
                {!ultimo && subtotal}
            </tbody>
            {resto.length > 0 && (
                <tbody>
                    {resto.map((item) => (
                        <Fila key={item.id} item={item} />
                    ))}
                </tbody>
            )}
            {ultimo && (
                <tbody className="break-inside-avoid">
                    <Fila item={ultimo} />
                    {subtotal}
                </tbody>
            )}
        </>
    );
}

export default function DocumentoPresupuesto({ documento }) {
    const datos = [
        ['Escuela', documento.escuela],
        ['Localidad', documento.localidad],
        ['Fecha', formatDia(documento.fecha)],
        [
            'Precios',
            `${documento.preciario}, mes base ${formatMes(documento.mesBase)}`,
        ],
    ];

    return (
        <article className="documento rounded-xl border border-superficie-300 bg-superficie-50 p-4 sm:p-6 print:rounded-none print:border-0 print:bg-transparent print:p-0">
            <header className="border-b-2 border-superficie-400 pb-4">
                <div className="flex flex-wrap items-start justify-between gap-3 print:flex-nowrap">
                    <h2 className="text-2xl font-bold">
                        Presupuesto{' '}
                        <span className="whitespace-nowrap tabular-nums">
                            {documento.etiqueta}
                        </span>
                    </h2>
                    <p className="min-w-0 break-words sm:text-right">
                        <strong className="block">{documento.autor.nombre}</strong>
                        {documento.autor.empresa}
                    </p>
                </div>
                <dl className="mt-3 grid gap-x-6 gap-y-2 sm:grid-cols-2 print:grid-cols-2">
                    {datos.map(([nombre, valor]) => (
                        <div key={nombre} className="min-w-0 break-words">
                            <dt className="inline text-texto-600">{nombre}: </dt>
                            <dd className="inline font-bold">{valor || '—'}</dd>
                        </div>
                    ))}
                </dl>
            </header>

            {documento.rubros.length === 0 && (
                <p className="py-6 text-center">
                    Este presupuesto todavía no tiene ítems.
                </p>
            )}

            {/* Escritorio e impresión: tabla. El encabezado se repite en cada hoja. */}
            {documento.rubros.length > 0 && (
                <table className="mt-4 hidden w-full text-sm lg:table print:table">
                    <thead>
                        <tr className="border-b-2 border-superficie-400 text-texto-600">
                            {COLUMNAS.map(([nombre, lado]) => (
                                <th
                                    key={nombre}
                                    scope="col"
                                    className={`py-2 pe-2 align-bottom font-bold last:pe-0 ${lado}`}
                                >
                                    {nombre}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    {documento.rubros.map((rubro) => (
                        <Rubro key={rubro.id} rubro={rubro} />
                    ))}
                </table>
            )}

            {/* Celular: cada rubro es un bloque con sus ítems en lista. */}
            <div className="mt-4 space-y-6 lg:hidden print:hidden">
                {documento.rubros.map((rubro) => (
                    <section key={rubro.id}>
                        <h3 className="break-words border-b-2 border-superficie-400 pb-1 text-lg font-bold">
                            {nombreRubro(rubro)}
                        </h3>
                        <ul className="divide-y divide-superficie-300">
                            {rubro.items.map((item) => (
                                <li key={item.id} className="py-3">
                                    <p className="break-words">
                                        {item.codigo && (
                                            <strong className="tabular-nums">
                                                {item.codigo}{' '}
                                            </strong>
                                        )}
                                        {item.designacion}
                                    </p>
                                    <p className="mt-1 break-words text-sm tabular-nums text-texto-600">
                                        {cantidad(item.cantidad)} {item.unidad} ×{' '}
                                        {precio(item.precioUnitario)}
                                    </p>
                                    <p className="break-words text-right font-bold tabular-nums">
                                        {formatPesos(item.importe)}
                                    </p>
                                </li>
                            ))}
                        </ul>
                        <div className="border-t-2 border-superficie-400 pt-2 text-right font-bold">
                            <p className="break-words tabular-nums">
                                Subtotal {formatPesos(rubro.subtotal)}
                            </p>
                            <p className="text-sm">{incidencia(rubro)}</p>
                        </div>
                    </section>
                ))}
            </div>

            <div className="mt-6 break-inside-avoid border-t-4 border-primario-800 pt-3">
                <p className="flex flex-wrap items-baseline justify-between gap-x-3">
                    <span className="text-2xl font-bold">Total</span>
                    <span className="break-words text-2xl font-bold tabular-nums sm:text-3xl print:text-2xl">
                        {formatPesos(documento.total)}
                    </span>
                </p>
                <p className="mt-1 break-words">{documento.totalEnLetras}</p>
            </div>
        </article>
    );
}
