import EncabezadoPagina from '@/Components/EncabezadoPagina';
import GuiaPasos from '@/Components/GuiaPasos';
import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';
import Formulario, { valoresDe } from './Formulario';
import SwitchPreciario from './SwitchPreciario';

export default function Crear({ preciarios }) {
    const disponible = preciarios.find((p) => p.mesBase);
    const { data, setData, post, processing, errors } = useForm({
        ...valoresDe(),
        preciario_id: disponible?.id ?? '',
    });

    const enviar = (e) => {
        e.preventDefault();
        post(route('presupuestos.store'));
    };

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

            <Tarjeta className="max-w-3xl">
                <form onSubmit={enviar} className="space-y-5">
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
                    <Formulario
                        data={data}
                        setData={setData}
                        errors={errors}
                    />
                    <PrimaryButton disabled={processing || !disponible}>
                        Crear presupuesto
                    </PrimaryButton>
                </form>
            </Tarjeta>
        </AuthenticatedLayout>
    );
}
