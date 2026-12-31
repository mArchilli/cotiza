import DangerButton from '@/Components/DangerButton';
import EncabezadoPagina from '@/Components/EncabezadoPagina';
import Insignia from '@/Components/Insignia';
import ModalConfirmacion from '@/Components/ModalConfirmacion';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import Tarjeta from '@/Components/Tarjeta';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatFecha } from '@/lib/formato';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Campos, { vacio } from './Campos';
import ModalInvitacion from './ModalInvitacion';

const acciones = {
    invitar: {
        titulo: '¿Reenviar la invitación?',
        texto: 'Se genera un enlace nuevo y el anterior deja de servir.',
        boton: 'Sí, reenviar la invitación',
        Boton: PrimaryButton,
    },
    desactivar: {
        titulo: '¿Desactivar la cuenta?',
        texto: 'Se cierra su sesión y no puede entrar hasta que la reactives. Sus datos se conservan.',
        boton: 'Sí, desactivar la cuenta',
        Boton: DangerButton,
    },
    reactivar: {
        titulo: '¿Reactivar la cuenta?',
        texto: 'Va a poder volver a ingresar con su contraseña. Si nunca la eligió, reenviale la invitación.',
        boton: 'Sí, reactivar la cuenta',
        Boton: PrimaryButton,
    },
};

export default function Editar({ contratista, invitacion, coloresPdf }) {
    const { data, setData, put, processing, errors } = useForm(
        Object.fromEntries(
            Object.keys(vacio).map((k) => [k, contratista[k] ?? '']),
        ),
    );
    const [modal, setModal] = useState(null);
    const [enviando, setEnviando] = useState(false);
    const [mostrada, setMostrada] = useState(invitacion);

    useEffect(() => setMostrada(invitacion), [invitacion]);

    const guardar = (e) => {
        e.preventDefault();
        put(route('admin.contratistas.update', contratista.id), {
            preserveScroll: true,
        });
    };

    const ejecutar = () => {
        setEnviando(true);
        router.post(
            route(`admin.contratistas.${modal}`, contratista.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    setEnviando(false);
                    setModal(null);
                },
            },
        );
    };

    // Queda la última acción mientras el modal se cierra.
    const [ultima, setUltima] = useState('invitar');
    const abrir = (accion) => {
        setUltima(accion);
        setModal(accion);
    };
    const accion = acciones[ultima];

    return (
        <AuthenticatedLayout
            header={
                <>
                    <Link
                        href={route('admin.contratistas')}
                        className="enlace"
                    >
                        ← Contratistas
                    </Link>
                    <div className="mt-2 flex flex-wrap items-center gap-3">
                        <EncabezadoPagina titulo={contratista.name} />
                        <Insignia
                            tono={contratista.activo ? 'exito' : 'peligro'}
                        >
                            {contratista.activo ? 'Activo' : 'Desactivado'}
                        </Insignia>
                    </div>
                    <p className="mt-1 text-sm text-texto-600">
                        Alta: {formatFecha(contratista.alta)} · Último acceso:{' '}
                        {contratista.ultimoAcceso
                            ? formatFecha(contratista.ultimoAcceso)
                            : 'nunca ingresó'}{' '}
                        · Presupuestos: {contratista.presupuestos}
                    </p>
                </>
            }
        >
            <Head title={contratista.name} />

            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,36rem)_1fr]">
                <Tarjeta>
                    <form onSubmit={guardar} className="space-y-5">
                        <Campos
                            data={data}
                            setData={setData}
                            errors={errors}
                            coloresPdf={coloresPdf}
                        />
                        <PrimaryButton disabled={processing}>
                            Guardar cambios
                        </PrimaryButton>
                    </form>
                </Tarjeta>

                <Tarjeta>
                    <h2 className="text-lg font-semibold">Acceso</h2>
                    <div className="mt-4 flex flex-wrap gap-3">
                        {contratista.activo ? (
                            <>
                                <SecondaryButton
                                    onClick={() => abrir('invitar')}
                                >
                                    Reenviar invitación
                                </SecondaryButton>
                                <DangerButton
                                    type="button"
                                    onClick={() => abrir('desactivar')}
                                >
                                    Desactivar
                                </DangerButton>
                            </>
                        ) : (
                            <PrimaryButton
                                type="button"
                                onClick={() => abrir('reactivar')}
                            >
                                Reactivar
                            </PrimaryButton>
                        )}
                    </div>
                </Tarjeta>
            </div>

            <ModalConfirmacion
                show={modal !== null}
                titulo={accion.titulo}
                onClose={() => setModal(null)}
                boton={
                    <accion.Boton
                        type="button"
                        disabled={enviando}
                        onClick={ejecutar}
                    >
                        {accion.boton}
                    </accion.Boton>
                }
            >
                <p>{accion.texto}</p>
            </ModalConfirmacion>

            <ModalInvitacion
                invitacion={mostrada}
                onClose={() => setMostrada(null)}
            />
        </AuthenticatedLayout>
    );
}
