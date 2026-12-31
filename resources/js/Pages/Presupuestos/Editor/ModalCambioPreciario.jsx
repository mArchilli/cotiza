import Aviso from '@/Components/Aviso';
import Insignia from '@/Components/Insignia';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import SeccionPlegable from '@/Components/SeccionPlegable';
import TextInput from '@/Components/TextInput';
import { esSinRed } from '@/lib/conexion';
import { formatMes, formatNumero, formatPesos } from '@/lib/formato';
import { router } from '@inertiajs/react';
import axios from 'axios';
import { useEffect, useState } from 'react';

const ESTADOS = {
    cambia: ['Cambia', 'exito'],
    precio_propio: ['Queda con mi precio', 'alerta'],
    sin_cambios: ['Sin cambios', 'neutro'],
};

const plano = (texto) =>
    texto.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();

const precio = (valor) => (valor === null ? '—' : formatPesos(valor));

const conSigno = (valor, texto) => `${Number(valor) > 0 ? '+' : ''}${texto}`;

function mensajeDe(error) {
    if (esSinRed(error)) {
        return 'No se pudo armar la vista previa porque no hay internet. Revisá la conexión y tocá Probar de nuevo.';
    }

    const { status, data } = error.response ?? {};

    if (status === 422) return Object.values(data.errors ?? {})[0]?.[0];
    if (status === 401 || status === 419) return 'Se venció la sesión. Recargá la página.';

    return 'No pudimos armar la vista previa. Probá de nuevo.';
}

function Lista({ items }) {
    return (
        <ul className="divide-y divide-superficie-300">
            {items.map((item) => (
                <li key={item.id} className="py-2 text-sm">
                    <p className="break-words">
                        <span className="me-2 font-bold tabular-nums">
                            {item.codigo ?? 'Libre'}
                        </span>
                        {item.designacion}
                    </p>
                    <div className="mt-1 flex flex-wrap items-center justify-between gap-2">
                        <Insignia tono={ESTADOS[item.estado][1]}>
                            {ESTADOS[item.estado][0]}
                        </Insignia>
                        <span className="tabular-nums">
                            {item.modo === 'total_manual' && 'Precio total del ítem: '}
                            {precio(item.anterior)} →{' '}
                            <strong>{precio(item.nuevo)}</strong>
                        </span>
                    </div>
                </li>
            ))}
        </ul>
    );
}

function TodosLosCambios({ items }) {
    const [buscar, setBuscar] = useState('');
    const palabras = plano(buscar).split(/\s+/).filter(Boolean);
    const visibles = items.filter((item) => {
        const texto = plano(`${item.codigo ?? 'libre'} ${item.designacion}`);

        return palabras.every((palabra) => texto.includes(palabra));
    });

    return (
        <SeccionPlegable titulo="Todos los ítems" cantidad={items.length}>
            <TextInput
                type="search"
                aria-label="Buscar en la lista de cambios por código o nombre"
                placeholder="Buscar por código o nombre"
                value={buscar}
                onChange={(e) => setBuscar(e.target.value)}
                className="block w-full"
            />
            <div className="mt-2 max-h-72 overflow-y-auto">
                {visibles.length > 0 ? (
                    <Lista items={visibles} />
                ) : (
                    <p className="py-3 text-sm text-texto-600">
                        Sin coincidencias
                    </p>
                )}
            </div>
        </SeccionPlegable>
    );
}

function Contenido({ vista }) {
    const { antes, despues, diferencia, cuenta, items } = vista;
    const propios = items.filter((item) => item.estado === 'precio_propio');

    return (
        <div className="space-y-4">
            <p className="text-sm text-texto-700">
                De <strong>{vista.actual.preciario}</strong>, mes base{' '}
                {formatMes(vista.actual.mesBase)}, a{' '}
                <strong>{vista.destino.preciario}</strong>, mes base{' '}
                {formatMes(vista.destino.mesBase)}.
            </p>

            <dl className="grid gap-3 rounded-xl border border-superficie-300 bg-superficie-100 p-4 sm:grid-cols-2">
                {[
                    ['Antes', antes],
                    ['Después', despues],
                ].map(([titulo, valores]) => (
                    <div key={titulo}>
                        <dt className="text-xs font-semibold text-texto-600">
                            {titulo}
                        </dt>
                        <dd className="tabular-nums">
                            <span className="block text-sm text-texto-600">
                                Subtotal {formatPesos(valores.subtotal)}
                            </span>
                            <span className="block text-xl font-bold text-acento-700">
                                {formatPesos(valores.total)}
                            </span>
                        </dd>
                    </div>
                ))}
                <div className="border-t border-superficie-300 pt-2 sm:col-span-2">
                    <dt className="text-xs font-semibold text-texto-600">
                        Diferencia en el total
                    </dt>
                    <dd className="font-bold tabular-nums">
                        {conSigno(diferencia.pesos, formatPesos(diferencia.pesos))}
                        {diferencia.porcentaje !== null &&
                            ` (${conSigno(diferencia.porcentaje, formatNumero(diferencia.porcentaje))} %)`}
                    </dd>
                </div>
            </dl>

            <ul className="flex flex-wrap gap-x-4 gap-y-1 text-sm font-semibold">
                <li>Cambian de precio: {cuenta.cambian}</li>
                <li>Quedan con mi precio: {cuenta.precioPropio}</li>
                <li>Sin cambios: {cuenta.sinCambios}</li>
            </ul>

            {propios.length > 0 && (
                <div className="rounded-xl border border-alerta-300 bg-alerta-50 px-4 py-3">
                    <p className="text-sm font-semibold text-alerta-800">
                        No tienen precio en {vista.destino.preciario}: quedan con
                        el precio de ahora como “Mi precio por unidad”, para
                        que los revises.
                    </p>
                    <div className="mt-2 max-h-56 overflow-y-auto">
                        <Lista items={propios} />
                    </div>
                </div>
            )}

            {items.length > 0 && <TodosLosCambios items={items} />}
        </div>
    );
}

/** Vista previa y confirmación. Se monta con el modal abierto para un destino. */
function Cambio({ presupuestoId, destino, actualiza, esperarGuardado, onClose }) {
    const [vista, setVista] = useState(null);
    const [error, setError] = useState(null);
    const [aplicando, setAplicando] = useState(false);
    // Se vuelve a pedir si al confirmar resultó que la vista quedó vieja.
    const [intento, setIntento] = useState(0);

    useEffect(() => {
        const control = new AbortController();
        setVista(null);

        // Primero se termina de guardar lo que se estaba editando.
        esperarGuardado()
            .then(() =>
                axios.get(
                    route('presupuestos.preciario.vista-previa', presupuestoId),
                    {
                        params: { preciario_id: destino.id },
                        signal: control.signal,
                    },
                ),
            )
            .then(({ data }) => setVista(data))
            .catch((e) => axios.isCancel(e) || setError(mensajeDe(e)));

        return () => control.abort();
    }, [presupuestoId, destino.id, esperarGuardado, intento]);

    const confirmar = () =>
        router.post(
            route('presupuestos.preciario.aplicar', presupuestoId),
            { preciario_id: destino.id, version_id: vista.destino.versionId },
            {
                preserveScroll: true,
                onStart: () => {
                    setAplicando(true);
                    setError(null);
                },
                onSuccess: onClose,
                onError: (errores) => {
                    setError(Object.values(errores)[0]);
                    setIntento((n) => n + 1);
                },
                onFinish: () => setAplicando(false),
            },
        );

    return (
        <div className="p-6">
            <h2 className="text-lg font-semibold">
                {actualiza
                    ? `Actualizar precios de ${destino.nombre}`
                    : `Cambiar a ${destino.nombre}`}
            </h2>

            <div className="mt-3 space-y-3" aria-live="polite">
                {error && <Aviso tipo="peligro">{error}</Aviso>}
                {error && !vista && (
                    <SecondaryButton
                        onClick={() => {
                            setError(null);
                            setIntento((n) => n + 1);
                        }}
                    >
                        Probar de nuevo
                    </SecondaryButton>
                )}
                {vista ? (
                    <Contenido vista={vista} />
                ) : (
                    !error && (
                        <p className="py-6 text-center text-sm text-texto-600">
                            Calculando los cambios…
                        </p>
                    )
                )}
            </div>

            <div className="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <SecondaryButton onClick={onClose}>No, volver</SecondaryButton>
                <PrimaryButton
                    type="button"
                    disabled={!vista || aplicando}
                    onClick={confirmar}
                >
                    {actualiza ? 'Sí, actualizar precios' : 'Sí, cambiar precios'}
                </PrimaryButton>
            </div>
        </div>
    );
}

export default function ModalCambioPreciario({ destino, onClose, ...props }) {
    // El último destino se recuerda para que el contenido no se vacíe al cerrar.
    const [ultimo, setUltimo] = useState(destino);

    if (destino && destino !== ultimo) setUltimo(destino);

    return (
        <Modal show={!!destino} onClose={onClose} maxWidth="xl">
            {ultimo && <Cambio destino={ultimo} onClose={onClose} {...props} />}
        </Modal>
    );
}
