import DocumentoPresupuesto from '@/Components/DocumentoPresupuesto';
import EncabezadoPagina from '@/Components/EncabezadoPagina';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import AvisoAprobado from './AvisoAprobado';
import Exportar from './Exportar';
import OtrasOpciones from './OtrasOpciones';

/** La ficha de un presupuesto aprobado: solo lectura. */
export default function Aprobado({ presupuesto, documento }) {
    return (
        <AuthenticatedLayout
            header={
                <>
                    <Link href={route('presupuestos.index')} className="enlace">
                        ← Mis presupuestos
                    </Link>
                    <p className="mt-2 font-bold tabular-nums text-texto-600">
                        {presupuesto.etiqueta}
                    </p>
                    <EncabezadoPagina titulo={documento.escuela} />
                </>
            }
        >
            <Head title={`${presupuesto.etiqueta} ${documento.escuela}`} />

            <AvisoAprobado presupuesto={presupuesto} />

            <Exportar presupuesto={presupuesto} />

            <DocumentoPresupuesto documento={documento} />

            <OtrasOpciones
                id={presupuesto.id}
                etiqueta={presupuesto.etiqueta}
                escuela={documento.escuela}
            />
        </AuthenticatedLayout>
    );
}
