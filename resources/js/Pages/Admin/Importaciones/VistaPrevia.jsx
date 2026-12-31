import Aviso from '@/Components/Aviso';
import Checkbox from '@/Components/Checkbox';
import DangerButton from '@/Components/DangerButton';
import EncabezadoPagina from '@/Components/EncabezadoPagina';
import Importe from '@/Components/Importe';
import InputLabel from '@/Components/InputLabel';
import ListaPaginada from '@/Components/ListaPaginada';
import ModalConfirmacion from '@/Components/ModalConfirmacion';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import SeccionPlegable from '@/Components/SeccionPlegable';
import Tarjeta from '@/Components/Tarjeta';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatMes, formatNumero } from '@/lib/formato';
import { Head, router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { CasillaActualizar, Conflicto, Repetido } from './Decisiones';

const CAMPOS = { designacion: 'Texto', unidad: 'Unidad', tipo: 'Tipo' };

const plano = (texto) =>
    texto
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .toLowerCase();

export default function VistaPrevia({ importacion, decisiones, vista }) {
    // El estado local manda: cada cambio se manda completo al servidor.
    const [elegidas, setElegidas] = useState(() => ({
        conflictos: { ...decisiones.conflictos },
        cambios: { ...decisiones.cambios },
        rubros: { ...decisiones.rubros },
        repetidos: { ...decisiones.repetidos },
    }));
    const [guardando, setGuardando] = useState(false);
    const [sinGuardar, setSinGuardar] = useState(false);
    const pendientes = useRef(0);

    const [busqueda, setBusqueda] = useState('');
    const [modal, setModal] = useState(null);
    const [vigente, setVigente] = useState(true);
    const [enviando, setEnviando] = useState(false);

    const guardar = (nuevas) => {
        setElegidas(nuevas);
        let guardado = false;

        router.patch(
            route('admin.importaciones.decisiones', importacion.id),
            nuevas,
            {
                preserveState: true,
                preserveScroll: true,
                // Acá y no antes: "Probar de nuevo" repite el mismo envío.
                onStart: () => {
                    guardado = false;
                    pendientes.current += 1;
                    setGuardando(true);
                },
                onSuccess: () => {
                    guardado = true;
                    setSinGuardar(false);
                },
                onError: () => setSinGuardar(true),
                onCancel: () => (guardado = true),
                onFinish: () => {
                    pendientes.current -= 1;
                    setGuardando(pendientes.current > 0);

                    if (!guardado) setSinGuardar(true);
                },
            },
        );
    };

    const poner = (grupo, clave, valor) => {
        const copia = { ...elegidas[grupo] };

        if (valor) {
            copia[clave] = valor;
        } else {
            delete copia[clave];
        }

        guardar({ ...elegidas, [grupo]: copia });
    };

    const marcarTodas = (marcar) =>
        guardar({
            ...elegidas,
            cambios: marcar
                ? Object.fromEntries(vista.cambios.map((c) => [c.fila, true]))
                : {},
            rubros: marcar
                ? Object.fromEntries(
                      vista.cambiosRubros.map((r) => [r.numero, true]),
                  )
                : {},
        });

    const confirmar = () => {
        setEnviando(true);
        router.post(
            route('admin.importaciones.confirmar', importacion.id),
            { vigente },
            {
                onFinish: () => {
                    setEnviando(false);
                    setModal(null);
                },
            },
        );
    };

    const descartar = () => {
        setEnviando(true);
        router.delete(route('admin.importaciones.descartar', importacion.id), {
            onFinish: () => setEnviando(false),
        });
    };

    const { resumen, confirmacion } = vista;
    const totalTextos = vista.cambios.length + vista.cambiosRubros.length;
    const textosMarcados =
        vista.cambios.filter((c) => elegidas.cambios[c.fila]).length +
        vista.cambiosRubros.filter((r) => elegidas.rubros[r.numero]).length;
    const sinResolver =
        vista.conflictos.filter((c) => !c.resuelto).length +
        vista.codigosSinResolver.length;
    const cambiosPrecio = vista.cambiosPrecio.filter((c) =>
        plano(`${c.codigo} ${c.designacion}`).includes(plano(busqueda.trim())),
    );
    const bloqueado = !!vista.motivo || guardando || sinGuardar;

    return (
        <AuthenticatedLayout
            header={
                <>
                    <EncabezadoPagina titulo="Vista previa" />
                    <p className="mt-1 break-words text-texto-600">
                        {importacion.preciario} · {importacion.archivo}
                        {importacion.hoja && ` · hoja ${importacion.hoja}`}
                    </p>
                </>
            }
        >
            <Head title="Vista previa" />

            <div className="space-y-4">
                <dl className="grid grid-cols-2 gap-3 lg:grid-cols-6">
                    <Dato nombre="Rubros">{resumen.rubros}</Dato>
                    <Dato nombre="Títulos">{resumen.titulos}</Dato>
                    <Dato nombre="Partidas">
                        {formatNumero(resumen.partidas, 0)}
                    </Dato>
                    <Dato nombre="Mes base">{formatMes(resumen.mesBase)}</Dato>
                    <Dato nombre="Unidades" chico>
                        {resumen.unidades.join(', ')}
                    </Dato>
                    <Dato nombre="Se compara con" chico>
                        {resumen.versionVigente
                            ? `Vigente de ${formatMes(resumen.versionVigente.mesBase)}`
                            : 'Sin versión vigente'}
                    </Dato>
                </dl>

                <SeccionPlegable
                    titulo="Conflictos y códigos repetidos"
                    cantidad={vista.conflictos.length + vista.repetidos.length}
                    tono={sinResolver ? 'peligro' : 'exito'}
                    abierta={
                        vista.conflictos.length + vista.repetidos.length > 0
                    }
                >
                    <ListaPaginada
                        elementos={[
                            ...vista.conflictos.map((c) => ({ conflicto: c })),
                            ...vista.repetidos.map((g) => ({ grupo: g })),
                        ]}
                        clave={(e) =>
                            e.conflicto
                                ? `c${e.conflicto.fila}`
                                : `r${e.grupo.codigo}`
                        }
                        vacio="No hay conflictos ni códigos repetidos."
                    >
                        {({ conflicto, grupo }) =>
                            conflicto ? (
                                <Conflicto
                                    conflicto={conflicto}
                                    decision={
                                        elegidas.conflictos[conflicto.fila]
                                    }
                                    onElegir={(valor) =>
                                        poner(
                                            'conflictos',
                                            conflicto.fila,
                                            valor,
                                        )
                                    }
                                />
                            ) : (
                                <Repetido
                                    grupo={grupo}
                                    decision={elegidas.repetidos[grupo.codigo]}
                                    onCambiar={(valor) =>
                                        poner('repetidos', grupo.codigo, valor)
                                    }
                                />
                            )
                        }
                    </ListaPaginada>
                </SeccionPlegable>

                <SeccionPlegable
                    titulo="Precios en 0"
                    cantidad={vista.preciosCero.length}
                    tono="alerta"
                >
                    {vista.preciosCero.length > 0 && (
                        <Aviso tipo="alerta" className="mb-2">
                            Estas partidas se cargan con precio $ 0,00.
                        </Aviso>
                    )}
                    <ListaPaginada
                        elementos={vista.preciosCero}
                        clave={(e) => e.fila}
                    >
                        {(item) => (
                            <Fila
                                codigo={item.codigo}
                                derecha={item.unidad}
                                texto={item.designacion}
                            />
                        )}
                    </ListaPaginada>
                </SeccionPlegable>

                <SeccionPlegable
                    titulo="Errores de celda y partidas sin precio"
                    cantidad={vista.errores.length}
                    tono="peligro"
                >
                    <Avisos elementos={vista.errores} />
                </SeccionPlegable>

                {vista.otrosAvisos.length > 0 && (
                    <SeccionPlegable
                        titulo="Otros avisos"
                        cantidad={vista.otrosAvisos.length}
                        tono="alerta"
                    >
                        <Avisos elementos={vista.otrosAvisos} />
                    </SeccionPlegable>
                )}

                <SeccionPlegable
                    titulo="Cambios de precio"
                    cantidad={vista.cambiosPrecio.length}
                >
                    <InputLabel
                        htmlFor="busqueda"
                        value="Buscar por código o texto"
                    />
                    <TextInput
                        id="busqueda"
                        type="search"
                        value={busqueda}
                        onChange={(e) => setBusqueda(e.target.value)}
                        className="mb-2 mt-1 block w-full max-w-md"
                    />
                    <ListaPaginada
                        key={busqueda}
                        elementos={cambiosPrecio}
                        clave={(e) => e.codigo}
                        vacio="Ningún precio cambia."
                    >
                        {(cambio) => (
                            <div className="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                <Fila
                                    codigo={cambio.codigo}
                                    texto={cambio.designacion}
                                />
                                <div className="flex shrink-0 items-baseline justify-end gap-4 text-sm">
                                    <Importe
                                        valor={cambio.anterior}
                                        className="text-texto-500 line-through"
                                    />
                                    <Importe
                                        valor={cambio.nuevo}
                                        className="font-bold"
                                    />
                                    <span className="w-20 text-right font-semibold tabular-nums">
                                        {cambio.porcentaje === null
                                            ? '—'
                                            : `${cambio.porcentaje > 0 ? '+' : ''}${formatNumero(cambio.porcentaje)} %`}
                                    </span>
                                </div>
                            </div>
                        )}
                    </ListaPaginada>
                </SeccionPlegable>

                <SeccionPlegable
                    titulo="Cambios de texto o unidad"
                    cantidad={totalTextos}
                    tono="alerta"
                >
                    {totalTextos > 0 && (
                        <>
                            <p className="text-sm text-texto-600">
                                El catálogo es compartido por todos los
                                preciarios: lo que actualices acá cambia para
                                todos.
                            </p>
                            <label className="mt-2 flex min-h-12 w-fit cursor-pointer items-center gap-2 font-semibold">
                                <Checkbox
                                    checked={textosMarcados === totalTextos}
                                    onChange={(e) =>
                                        marcarTodas(e.target.checked)
                                    }
                                />
                                Marcar todas
                            </label>
                        </>
                    )}
                    <ListaPaginada
                        elementos={[...vista.cambiosRubros, ...vista.cambios]}
                        clave={(e) => e.fila ?? `rubro-${e.numero}`}
                        vacio="No hay cambios de texto ni de unidad."
                    >
                        {(cambio) => {
                            const esRubro = cambio.numero !== undefined;
                            const grupo = esRubro ? 'rubros' : 'cambios';
                            const clave = esRubro ? cambio.numero : cambio.fila;
                            const campos = esRubro
                                ? [{ campo: 'designacion', ...cambio }]
                                : cambio.campos;

                            return (
                                <div className="text-sm">
                                    <p className="font-bold">
                                        {esRubro
                                            ? `Rubro ${cambio.numero}`
                                            : cambio.codigo}
                                    </p>
                                    {campos.map((c) => (
                                        <p
                                            key={c.campo}
                                            className="mt-1 break-words"
                                        >
                                            <span className="text-texto-600">
                                                {CAMPOS[c.campo]}:{' '}
                                            </span>
                                            <span className="text-texto-500 line-through">
                                                {c.anterior || '—'}
                                            </span>{' '}
                                            → <strong>{c.nuevo || '—'}</strong>
                                        </p>
                                    ))}
                                    <CasillaActualizar
                                        marcada={!!elegidas[grupo][clave]}
                                        onCambiar={(marcada) =>
                                            poner(grupo, clave, marcada)
                                        }
                                    />
                                </div>
                            );
                        }}
                    </ListaPaginada>
                </SeccionPlegable>

                <SeccionPlegable
                    titulo="Ítems nuevos"
                    cantidad={vista.itemsNuevos.length}
                    tono="exito"
                >
                    <ListaPaginada
                        elementos={vista.itemsNuevos}
                        clave={(e) => e.fila}
                        vacio="No hay ítems nuevos."
                    >
                        {(item) => (
                            <Fila
                                codigo={item.codigo}
                                texto={item.designacion}
                                fuerte={item.esTitulo}
                                derecha={
                                    item.precio !== null && (
                                        <>
                                            <Importe valor={item.precio} />
                                            <span className="block text-right text-texto-600">
                                                por {item.unidad}
                                            </span>
                                        </>
                                    )
                                }
                            />
                        )}
                    </ListaPaginada>
                </SeccionPlegable>

                <SeccionPlegable
                    titulo="Ítems del catálogo que no vienen en el archivo"
                    cantidad={vista.faltantes.length}
                    tono="alerta"
                >
                    {vista.faltantes.length > 0 && (
                        <p className="mb-2 text-sm text-texto-600">
                            No se borran: quedan sin precio en esta versión.
                        </p>
                    )}
                    <ListaPaginada
                        elementos={vista.faltantes}
                        clave={(e) => e.codigo}
                        vacio="Vienen todos."
                    >
                        {(item) => (
                            <Fila
                                codigo={item.codigo}
                                texto={item.designacion}
                            />
                        )}
                    </ListaPaginada>
                </SeccionPlegable>

                <Tarjeta className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <p
                        role="status"
                        className="text-sm font-semibold text-texto-700"
                    >
                        {sinGuardar
                            ? 'No se pudo guardar la última decisión. Recargá la página.'
                            : guardando
                              ? 'Guardando…'
                              : (vista.motivo ?? 'Todo listo para confirmar.')}
                    </p>
                    <div className="flex flex-wrap gap-3">
                        <SecondaryButton onClick={() => setModal('descartar')}>
                            Descartar
                        </SecondaryButton>
                        <PrimaryButton
                            type="button"
                            disabled={bloqueado}
                            onClick={() => setModal('confirmar')}
                        >
                            Confirmar carga
                        </PrimaryButton>
                    </div>
                </Tarjeta>
            </div>

            <ModalConfirmacion
                show={modal === 'confirmar'}
                titulo="Confirmar carga"
                onClose={() => setModal(null)}
                boton={
                    <PrimaryButton
                        type="button"
                        disabled={enviando}
                        onClick={confirmar}
                    >
                        {enviando ? 'Cargando…' : 'Sí, cargar los precios'}
                    </PrimaryButton>
                }
            >
                <ul className="list-disc ps-5">
                    <li>
                        {formatNumero(confirmacion.partidas, 0)} partidas de{' '}
                        {importacion.preciario}, mes base{' '}
                        {formatMes(resumen.mesBase)}
                    </li>
                    <li>{confirmacion.preciosCero} con precio en 0</li>
                    <li>
                        {confirmacion.textos} textos del catálogo se actualizan
                    </li>
                </ul>
                <label className="flex min-h-12 w-fit cursor-pointer items-center gap-2 font-semibold">
                    <Checkbox
                        checked={vigente}
                        onChange={(e) => setVigente(e.target.checked)}
                    />
                    Marcar como vigente ahora
                </label>
            </ModalConfirmacion>

            <ModalConfirmacion
                show={modal === 'descartar'}
                titulo="¿Descartar la carga?"
                onClose={() => setModal(null)}
                boton={
                    <DangerButton
                        type="button"
                        disabled={enviando}
                        onClick={descartar}
                    >
                        Sí, descartar la carga
                    </DangerButton>
                }
            >
                <p>Se borra el archivo subido y las decisiones tomadas.</p>
            </ModalConfirmacion>
        </AuthenticatedLayout>
    );
}

function Dato({ nombre, chico = false, children }) {
    return (
        <div className="min-w-0 rounded-xl border border-superficie-300 bg-superficie-50 p-4">
            <dt className="text-sm text-texto-600">{nombre}</dt>
            <dd
                className={`mt-1 break-words font-bold tabular-nums ${chico ? 'text-sm' : 'text-xl'}`}
            >
                {children}
            </dd>
        </div>
    );
}

function Fila({ codigo, texto, derecha, fuerte = false }) {
    return (
        <div className="flex min-w-0 items-start justify-between gap-3 text-sm">
            <p className={`min-w-0 break-words ${fuerte ? 'font-bold' : ''}`}>
                <span className="me-2 font-bold tabular-nums">{codigo}</span>
                {texto}
            </p>
            {derecha && <div className="shrink-0">{derecha}</div>}
        </div>
    );
}

function Avisos({ elementos }) {
    return (
        <ListaPaginada
            elementos={elementos}
            clave={(e) => `${e.tipo}-${e.filas.join()}-${e.mensaje}`}
        >
            {(aviso) => (
                <p className="break-words text-sm">
                    <span className="me-2 font-bold">
                        Fila {aviso.filas.join(', ')}
                    </span>
                    {aviso.mensaje}
                </p>
            )}
        </ListaPaginada>
    );
}
