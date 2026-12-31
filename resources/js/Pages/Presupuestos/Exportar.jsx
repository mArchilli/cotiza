import PrimaryButton, { claseBotonPrimario } from '@/Components/PrimaryButton';
import SecondaryButton, {
    claseBotonSecundario,
} from '@/Components/SecondaryButton';
import { esSinRed } from '@/lib/conexion';
import axios from 'axios';
import { useEffect, useState } from 'react';

/*
 * Compartir, descargar e imprimir un presupuesto aprobado.
 *
 * El PDF se baja apenas se abre la pantalla: navigator.share tiene que llamarse
 * dentro del mismo toque (Safari en iPhone lo exige), sin esperar una descarga.
 */

const PDF = 'application/pdf';

/** Solo hay archivos para compartir con HTTPS y en navegadores que lo admiten. */
const puedeCompartir = (archivo) =>
    window.isSecureContext &&
    !!navigator.share &&
    !!navigator.canShare?.({ files: [archivo] });

function Accion({ explicacion, children }) {
    return (
        <li className="flex flex-col gap-1 sm:items-start">
            {children}
            <p className="text-texto-600">{explicacion}</p>
        </li>
    );
}

export default function Exportar({ presupuesto }) {
    const url = route('presupuestos.pdf', presupuesto.id);
    const descarga = route('presupuestos.pdf', {
        presupuesto: presupuesto.id,
        descargar: 1,
    });
    const [compartible] = useState(() =>
        puedeCompartir(new File([''], 'prueba.pdf', { type: PDF })),
    );
    // { estado: 'preparando' | 'listo' | 'error' | 'sin-compartir', archivo }
    const [pdf, setPdf] = useState({ estado: 'preparando' });
    const [intento, setIntento] = useState(0);
    const [noSeAbrio, setNoSeAbrio] = useState(false);

    useEffect(() => {
        if (!compartible) return;

        const control = new AbortController();
        setPdf({ estado: 'preparando' });

        axios
            .get(url, { responseType: 'blob', signal: control.signal })
            .then(({ data }) => {
                // Con la sesión vencida llega la pantalla de ingreso, no un PDF.
                if (data.type !== PDF) throw new Error();

                const archivo = new File([data], presupuesto.nombrePdf, {
                    type: PDF,
                });
                setPdf(
                    puedeCompartir(archivo)
                        ? { estado: 'listo', archivo }
                        : { estado: 'sin-compartir' },
                );
            })
            .catch((error) => {
                if (!axios.isCancel(error)) {
                    setPdf({ estado: 'error', sinRed: esSinRed(error) });
                }
            });

        return () => control.abort();
    }, [url, presupuesto.nombrePdf, compartible, intento]);

    const compartir = () => {
        setNoSeAbrio(false);
        navigator
            .share({
                files: [pdf.archivo],
                title: presupuesto.nombrePdf.replace(/\.pdf$/, ''),
            })
            .catch((error) => {
                // Cerrar el menú sin elegir no es un error.
                if (error.name !== 'AbortError') setNoSeAbrio(true);
            });
    };

    const seComparte = compartible && pdf.estado !== 'sin-compartir';

    return (
        <section
            aria-label="Compartir y descargar"
            className="mb-4 rounded-xl border border-superficie-300 bg-superficie-50 p-4 print:hidden sm:p-6"
        >
            <ul className="grid gap-4 sm:grid-cols-2">
                {seComparte ? (
                    <Accion explicacion="Abre las opciones de tu celular para mandarlo por WhatsApp, correo o a la impresora.">
                        {pdf.estado === 'error' ? (
                            <>
                                <p
                                    role="alert"
                                    className="font-bold text-peligro-700"
                                >
                                    {pdf.sinRed
                                        ? 'No se pudo preparar el PDF porque no hay internet. Revisá la conexión y tocá Probar de nuevo.'
                                        : 'No pudimos preparar el PDF. Probá de nuevo.'}
                                </p>
                                <PrimaryButton
                                    type="button"
                                    onClick={() => setIntento((n) => n + 1)}
                                    className="!text-lg"
                                >
                                    Probar de nuevo
                                </PrimaryButton>
                            </>
                        ) : (
                            <PrimaryButton
                                type="button"
                                disabled={pdf.estado !== 'listo'}
                                onClick={compartir}
                                className="!text-lg"
                            >
                                {pdf.estado === 'listo'
                                    ? 'Compartir PDF'
                                    : 'Preparando el PDF…'}
                            </PrimaryButton>
                        )}
                        {noSeAbrio && (
                            <p role="alert" className="font-bold text-peligro-700">
                                No se abrió el menú. Tocá “Descargar PDF” y
                                mandalo desde tus archivos.
                            </p>
                        )}
                    </Accion>
                ) : (
                    <Accion explicacion="Guarda el archivo para mandarlo o imprimirlo.">
                        <a href={descarga} className={`${claseBotonPrimario} !text-lg`}>
                            Descargar PDF
                        </a>
                    </Accion>
                )}

                {seComparte && (
                    <Accion explicacion="Guarda el archivo en este dispositivo.">
                        <a href={descarga} className={claseBotonSecundario}>
                            Descargar PDF
                        </a>
                    </Accion>
                )}
                <Accion explicacion="La misma lista en una planilla, para hacer cuentas.">
                    <a
                        href={route('presupuestos.excel', presupuesto.id)}
                        className={claseBotonSecundario}
                    >
                        Descargar Excel
                    </a>
                </Accion>
                <Accion explicacion="Abre el PDF en otra pestaña para imprimirlo desde ahí.">
                    <a
                        href={url}
                        target="_blank"
                        rel="noopener"
                        className={claseBotonSecundario}
                    >
                        Imprimir
                    </a>
                </Accion>
            </ul>
        </section>
    );
}
