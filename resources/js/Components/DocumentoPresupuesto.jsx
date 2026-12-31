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
// Con honorarios, la incidencia es sobre el total de obra, no sobre el general.
const incidencia = (rubro, conHonorarios) =>
    `${formatNumero(rubro.incidencia)} % del total${conHonorarios ? ' de obra' : ''}`;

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
function Rubro({ rubro, conHonorarios }) {
    const titulo = (
        <tr className="border-b border-[var(--pdf)] bg-[var(--pdf-suave)]">
            <th
                colSpan={6}
                scope="colgroup"
                className="px-2 py-2 text-left font-titulo text-lg font-bold"
            >
                {nombreRubro(rubro)}
            </th>
        </tr>
    );
    const subtotal = (
        <tr className="border-b-2 border-[var(--pdf)] font-bold">
            <td colSpan={5} className="py-2 pe-2 text-right">
                Subtotal del rubro · {incidencia(rubro, conHonorarios)}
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

const COLUMNAS_MANUAL = [
    ['N°', 'text-left'],
    ['Descripción', 'text-left'],
    ...COLUMNAS.slice(2),
];

/** Cargado a mano: una tabla simple, sin rubros ni incidencia. */
function ListaManual({ items }) {
    if (items.length === 0) {
        return <p className="py-6 text-center">Este presupuesto todavía no tiene ítems.</p>;
    }

    return (
        <>
            <table className="mt-4 hidden w-full text-sm lg:table print:table">
                <thead>
                    <tr className="bg-[var(--pdf)] text-[var(--pdf-letra)]">
                        {COLUMNAS_MANUAL.map(([nombre, lado]) => (
                            <th
                                key={nombre}
                                scope="col"
                                className={`px-1 py-2 align-bottom font-bold first:ps-2 last:pe-2 ${lado}`}
                            >
                                {nombre}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {items.map((item) => (
                        <Fila key={item.id} item={{ ...item, codigo: String(item.numero) }} />
                    ))}
                </tbody>
            </table>

            <ul className="mt-4 divide-y divide-superficie-300 border-b-2 border-[var(--pdf)] lg:hidden print:hidden">
                {items.map((item) => (
                    <li key={item.id} className="py-3">
                        <p className="break-words">
                            <strong className="tabular-nums">{item.numero}. </strong>
                            {item.designacion}
                        </p>
                        <p className="mt-1 break-words text-sm tabular-nums text-texto-600">
                            {cantidad(item.cantidad)} {item.unidad} × {precio(item.precioUnitario)}
                        </p>
                        <p className="break-words text-right font-bold tabular-nums">
                            {formatPesos(item.importe)}
                        </p>
                    </li>
                ))}
            </ul>
        </>
    );
}

function Parcial({ nombre, importe }) {
    return (
        <div className="flex flex-wrap items-baseline justify-between gap-x-3 py-2">
            <dt>{nombre}</dt>
            <dd className="ms-auto break-words tabular-nums">
                {formatPesos(importe)}
            </dd>
        </div>
    );
}

export default function DocumentoPresupuesto({ documento }) {
    // Los opcionales, solo si están cargados.
    const datos = [
        ['Escuela', documento.escuela],
        ['Dirección', documento.direccion],
        ['Localidad', documento.localidad],
        ['Fecha', formatDia(documento.fecha)],
        ['Plazo de obra', documento.plazoObra],
        [
            'Precios',
            !documento.manual &&
                `${documento.preciario}, mes base ${formatMes(documento.mesBase)}`,
        ],
    ].filter(([, valor]) => valor);

    // El color de quien emite: es un dato, llega como variable CSS.
    const { principal, letra, suave } = documento.colores;
    const { honorarios } = documento;

    return (
        <article
            style={{
                '--pdf': principal,
                '--pdf-letra': letra,
                '--pdf-suave': suave,
            }}
            className="documento rounded-xl border border-superficie-300 bg-superficie-50 p-4 sm:p-6 print:rounded-none print:border-0 print:bg-transparent print:p-0"
        >
            <header className="border-b-2 border-[var(--pdf)] pb-4">
                <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 rounded-lg bg-[var(--pdf)] px-4 py-3 text-[var(--pdf-letra)] print:flex-nowrap print:rounded-none">
                    <div className="min-w-0 break-words">
                        <p className="font-titulo text-2xl font-bold">
                            {documento.emisor}
                        </p>
                        {documento.emisorPersona && (
                            <p className="text-sm">{documento.emisorPersona}</p>
                        )}
                    </div>
                    <h2 className="text-lg font-bold">
                        Presupuesto{' '}
                        <span className="whitespace-nowrap tabular-nums">
                            {documento.etiqueta}
                        </span>
                    </h2>
                </div>
                <dl className="mt-3 grid gap-x-6 gap-y-2 sm:grid-cols-2 print:grid-cols-2">
                    {datos.map(([nombre, valor]) => (
                        <div key={nombre} className="min-w-0 break-words">
                            <dt className="inline text-texto-600">{nombre}: </dt>
                            <dd className="inline font-bold">{valor}</dd>
                        </div>
                    ))}
                </dl>
            </header>

            {documento.manual && <ListaManual items={documento.items} />}

            {!documento.manual && documento.rubros.length === 0 && (
                <p className="py-6 text-center">
                    Este presupuesto todavía no tiene ítems.
                </p>
            )}

            {/* Escritorio e impresión: tabla. El encabezado se repite en cada hoja. */}
            {documento.rubros.length > 0 && (
                <table className="mt-4 hidden w-full text-sm lg:table print:table">
                    <thead>
                        <tr className="bg-[var(--pdf)] text-[var(--pdf-letra)]">
                            {COLUMNAS.map(([nombre, lado]) => (
                                <th
                                    key={nombre}
                                    scope="col"
                                    className={`px-1 py-2 align-bottom font-bold first:ps-2 last:pe-2 ${lado}`}
                                >
                                    {nombre}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    {documento.rubros.map((rubro) => (
                        <Rubro
                            key={rubro.id}
                            rubro={rubro}
                            conHonorarios={!!honorarios}
                        />
                    ))}
                </table>
            )}

            {/* Celular: cada rubro es un bloque con sus ítems en lista. */}
            <div className="mt-4 space-y-6 lg:hidden print:hidden">
                {documento.rubros.map((rubro) => (
                    <section key={rubro.id}>
                        <h3 className="break-words border-b-2 border-[var(--pdf)] bg-[var(--pdf-suave)] px-2 py-1 text-lg font-bold">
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
                        <div className="border-t-2 border-[var(--pdf)] pt-2 text-right font-bold">
                            <p className="break-words tabular-nums">
                                Subtotal {formatPesos(rubro.subtotal)}
                            </p>
                            <p className="text-sm">
                                {incidencia(rubro, !!honorarios)}
                            </p>
                        </div>
                    </section>
                ))}
            </div>

            <div className="mt-6 break-inside-avoid">
                {honorarios && (
                    <dl className="mb-2 divide-y divide-superficie-300 px-4 text-lg font-bold">
                        <Parcial
                            nombre="Total de obra"
                            importe={documento.totalObra}
                        />
                        <Parcial
                            nombre={`Honorarios del representante técnico${honorarios.porcentaje === null ? '' : ` (${formatCantidad(honorarios.porcentaje)} %)`}`}
                            importe={honorarios.importe}
                        />
                    </dl>
                )}
                <p className="flex flex-wrap items-baseline justify-between gap-x-3 rounded-lg bg-[var(--pdf)] px-4 py-3 text-[var(--pdf-letra)] print:rounded-none">
                    <span className="text-2xl font-bold">
                        {honorarios ? 'Total general' : 'Total'}
                    </span>
                    <span className="break-words text-2xl font-bold tabular-nums sm:text-3xl print:text-2xl">
                        {formatPesos(documento.total)}
                    </span>
                </p>
                <p className="mt-2 break-words">{documento.totalEnLetras}</p>
            </div>
        </article>
    );
}
