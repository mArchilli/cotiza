import EncabezadoPagina from '@/Components/EncabezadoPagina';
import GuiaPasos from '@/Components/GuiaPasos';
import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';
import Formulario, { valoresDe } from './Formulario';
import SwitchPreciario from './SwitchPreciario';

const MODOS = [
    ['preciario', 'Con preciario', 'Buscás los ítems en la lista oficial de precios'],
    ['manual', 'Cargar todo a mano', 'Escribís cada ítem con su precio'],
];

export default function Crear({ preciarios }) {
    const disponible = preciarios.find((p) => p.mesBase);
    const { data, setData, post, processing, errors } = useForm({
        ...valoresDe(),
        // Vacío hasta que se elija.
        modo: '',
        preciario_id: disponible?.id ?? '',
    });

    const enviar = (e) => {
        e.preventDefault();
        post(route('presupuestos.store'));
    };

    const manual = data.modo === 'manual';

    return (
        <AuthenticatedLayout
            header={
                <>
                    <GuiaPasos actual={1} />
                    <EncabezadoPagina titulo="Nuevo presupuesto" />
                </>
            }
        >
            <Head title="Nuevo presupuesto" />

            {!data.modo ? (
                <div className="max-w-3xl">
                    <h2 className="text-2xl font-bold">¿Cómo lo querés armar?</h2>
                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        {MODOS.map(([modo, titulo, detalle]) => (
                            <button
                                key={modo}
                                type="button"
                                onClick={() => setData('modo', modo)}
                                className="rounded-xl border-2 border-primario-600 bg-superficie-50 p-6 text-start hover:bg-primario-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500"
                            >
                                <span className="block font-titulo text-2xl font-bold text-primario-800">
                                    {titulo}
                                </span>
                                <span className="mt-2 block text-lg">{detalle}</span>
                            </button>
                        ))}
                    </div>
                </div>
            ) : (
                <Tarjeta className="max-w-3xl">
                    <form onSubmit={enviar} className="space-y-5">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <p className="text-lg font-bold">
                                {MODOS.find(([modo]) => modo === data.modo)[1]}
                            </p>
                            <SecondaryButton onClick={() => setData('modo', '')}>
                                Elegir de otra forma
                            </SecondaryButton>
                        </div>
                        {!manual && (
                            <div>
                                <SwitchPreciario
                                    preciarios={preciarios}
                                    valor={data.preciario_id}
                                    onElegir={(id) => setData('preciario_id', id)}
                                />
                                <InputError
                                    message={errors.preciario_id}
                                    className="mt-2"
                                />
                            </div>
                        )}
                        <Formulario data={data} setData={setData} errors={errors} />
                        <PrimaryButton disabled={processing || (!manual && !disponible)}>
                            Crear presupuesto
                        </PrimaryButton>
                    </form>
                </Tarjeta>
            )}
        </AuthenticatedLayout>
    );
}
