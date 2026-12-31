import EncabezadoPagina from '@/Components/EncabezadoPagina';
import EstadoVacio from '@/Components/EstadoVacio';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, usePage } from '@inertiajs/react';

export default function Dashboard() {
    const user = usePage().props.auth.user;

    return (
        <AuthenticatedLayout
            header={<EncabezadoPagina titulo={`¡Hola, ${user.name}!`} />}
        >
            <Head title="Inicio" />

            <div className="grid gap-6 lg:grid-cols-2">
                <EstadoVacio
                    titulo="Presupuestos"
                    descripcion="Acá vas a ver los presupuestos que armes."
                />

                {user.rol === 'superadmin' && (
                    <EstadoVacio
                        titulo="Preciarios"
                        descripcion="Acá vas a ver los preciarios que cargues."
                    />
                )}
            </div>
        </AuthenticatedLayout>
    );
}
