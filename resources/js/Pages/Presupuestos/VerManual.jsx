import EncabezadoPagina from '@/Components/EncabezadoPagina';
import GuiaPasos from '@/Components/GuiaPasos';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import axios from 'axios';
import { useCallback, useRef, useState } from 'react';
import BarraTotal from './Editor/BarraTotal';
import DatosPresupuesto from './Editor/DatosPresupuesto';
import FilaManual, { columnasManual } from './Editor/FilaManual';
import FormularioItemManual from './Editor/FormularioItemManual';
import useGuardado from './Editor/useGuardado';
import OtrasOpciones from './OtrasOpciones';

/** La ficha de un presupuesto cargado a mano: sin preciario ni rubros. */
export default function VerManual({ presupuesto, totales, rubros, unidades }) {
    const [enfocar, setEnfocar] = useState(null);
    const enfocado = useCallback(() => setEnfocar(null), []);
    const { estado, enviar, esperar } = useGuardado();
    // Las filas con algo escrito que no se puede guardar.
    const invalidas = useRef(new Set());
    const invalido = useCallback((id, mal) => {
        invalidas.current[mal ? 'add' : 'delete'](id);
    }, []);
    // Sin rubros, la ficha llega toda junta y en orden.
    const items = rubros.flatMap((rubro) => rubro.items);

    return (
        <AuthenticatedLayout
            header={
                <>
                    <Link href={route('presupuestos.index')} className="enlace">
                        ← Mis presupuestos
                    </Link>
                    <div className="mt-2">
                        <GuiaPasos actual={2} />
                    </div>
                    <p className="font-bold tabular-nums text-texto-600">
                        {presupuesto.etiqueta}
                    </p>
                    <EncabezadoPagina titulo={presupuesto.escuela} />
                </>
            }
        >
            <Head title={`${presupuesto.etiqueta} ${presupuesto.escuela}`} />

            <DatosPresupuesto presupuesto={presupuesto} />

            <div className="mt-4">
                <FormularioItemManual
                    presupuestoId={presupuesto.id}
                    unidades={unidades}
                    onAgregar={(datos) =>
                        enviar(() =>
                            axios.post(
                                route('presupuestos.items.manual', presupuesto.id),
                                datos,
                            ),
                        )
                    }
                />
            </div>

            <h2 className="mt-8 text-2xl font-bold">Ítems</h2>

            {items.length === 0 ? (
                <div className="mt-3 rounded-xl border-2 border-dashed border-superficie-400 px-4 py-10 text-center">
                    <p className="font-semibold">
                        Este presupuesto todavía no tiene ítems
                    </p>
                    <p className="mt-1 text-texto-600">
                        Completá los campos de arriba y tocá “Agregar ítem”.
                    </p>
                </div>
            ) : (
                <div className="mt-3 xl:rounded-xl xl:border xl:border-superficie-300 xl:bg-superficie-50">
                    <div
                        aria-hidden="true"
                        className={`hidden border-b border-superficie-300 px-4 py-2 font-bold text-texto-600 ${columnasManual}`}
                    >
                        <span>N°</span>
                        <span>Nombre del ítem</span>
                        <span>Unidad</span>
                        <span className="text-right">Cantidad</span>
                        <span className="text-right">Precio</span>
                    </div>
                    <ol
                        aria-label="Ítems del presupuesto"
                        className="space-y-3 xl:space-y-0"
                    >
                        {items.map((item, i) => (
                            <FilaManual
                                key={item.id}
                                presupuestoId={presupuesto.id}
                                item={item}
                                numero={i + 1}
                                cuantos={items.length}
                                enviar={enviar}
                                enfocar={enfocar}
                                onEnfocado={enfocado}
                                onInvalido={invalido}
                            />
                        ))}
                    </ol>
                </div>
            )}

            <OtrasOpciones
                id={presupuesto.id}
                etiqueta={presupuesto.etiqueta}
                escuela={presupuesto.escuela}
            />

            <BarraTotal
                presupuestoId={presupuesto.id}
                totales={totales}
                rubros={rubros}
                estado={estado}
                esperar={esperar}
                exigeCantidad
                sinGuardar={() => [...invalidas.current][0]}
                // Al cerrarse el modal devuelve el foco a su botón: se espera.
                onIr={(id, campo) =>
                    setTimeout(() => setEnfocar({ id, campo, vez: Date.now() }), 350)
                }
            />
        </AuthenticatedLayout>
    );
}
