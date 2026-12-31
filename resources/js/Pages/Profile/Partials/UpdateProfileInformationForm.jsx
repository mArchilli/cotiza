import CampoColorPdf from '@/Components/CampoColorPdf';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Link, useForm, usePage } from '@inertiajs/react';

export default function UpdateProfileInformation({
    mustVerifyEmail,
    status,
    emisor,
    coloresPdf,
    className = '',
}) {
    const user = usePage().props.auth.user;
    // Solo el superadmin cambia su empresa y su color: le llegan los colores.
    const propios = !!coloresPdf;

    const { data, setData, patch, errors, processing } =
        useForm({
            name: user.name,
            email: user.email,
            ...(propios && {
                empresa: emisor.empresa ?? '',
                color_pdf: emisor.color_pdf ?? '',
            }),
        });

    const submit = (e) => {
        e.preventDefault();

        patch(route('profile.update'));
    };

    return (
        <section className={className}>
            <header>
                <h2 className="text-lg font-semibold text-texto-900">
                    Datos del perfil
                </h2>

                <p className="mt-1 text-sm text-texto-600">
                    Actualizá tu nombre y tu correo electrónico.
                </p>
            </header>

            <form onSubmit={submit} className="mt-6 space-y-6">
                <div>
                    <InputLabel htmlFor="name" value="Nombre" />

                    <TextInput
                        id="name"
                        className="mt-1 block w-full"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        required
                        isFocused
                        autoComplete="name"
                    />

                    <InputError className="mt-2" message={errors.name} />
                </div>

                <div>
                    <InputLabel htmlFor="email" value="Correo electrónico" />

                    <TextInput
                        id="email"
                        type="email"
                        className="mt-1 block w-full"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        required
                        autoComplete="username"
                    />

                    <InputError className="mt-2" message={errors.email} />
                </div>

                {propios ? (
                    <>
                        <div>
                            <InputLabel
                                htmlFor="empresa"
                                value="Nombre de la empresa"
                            />
                            <TextInput
                                id="empresa"
                                className="mt-1 block w-full"
                                value={data.empresa}
                                onChange={(e) =>
                                    setData('empresa', e.target.value)
                                }
                                maxLength={255}
                                autoComplete="organization"
                                aria-describedby="empresa-ayuda"
                            />
                            <p id="empresa-ayuda" className="mt-1 text-texto-600">
                                Es el nombre que aparece arriba en sus
                                presupuestos y PDF
                            </p>
                            <InputError
                                className="mt-2"
                                message={errors.empresa}
                            />
                        </div>

                        <CampoColorPdf
                            valor={data.color_pdf}
                            onElegir={(color) => setData('color_pdf', color)}
                            colores={coloresPdf}
                            emisor={data.empresa || data.name}
                            error={errors.color_pdf}
                        />
                    </>
                ) : (
                    <div>
                        <p className="font-bold text-texto-800">
                            Nombre de la empresa
                        </p>
                        <p className="break-words text-lg">
                            {emisor.empresa || 'Sin empresa cargada'}
                        </p>
                        <p className="text-texto-600">
                            Es el nombre que aparece arriba en tus presupuestos.
                            La carga el administrador.
                        </p>
                    </div>
                )}

                {mustVerifyEmail && user.email_verified_at === null && (
                    <div>
                        <p className="mt-2 text-sm text-texto-800">
                            Tu correo no está verificado.{' '}
                            <Link
                                href={route('verification.send')}
                                method="post"
                                as="button"
                                className="enlace"
                            >
                                Hacé clic acá para reenviar el correo de verificación.
                            </Link>
                        </p>

                        {status === 'verification-link-sent' && (
                            <div className="mt-2 text-sm font-medium text-exito-700">
                                Te enviamos un nuevo enlace de verificación a tu correo.
                            </div>
                        )}
                    </div>
                )}

                <div>
                    <PrimaryButton disabled={processing}>Guardar</PrimaryButton>
                </div>
            </form>
        </section>
    );
}
