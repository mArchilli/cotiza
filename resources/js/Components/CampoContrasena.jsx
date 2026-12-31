import TextInput from '@/Components/TextInput';
import { forwardRef, useEffect, useRef, useState } from 'react';

/*
 * Campo de contraseña con botón para verla. Al enviar el formulario vuelve a
 * quedar oculta, para que no quede a la vista si algo sale mal.
 */
export default forwardRef(function CampoContrasena(
    { className = '', ...props },
    ref,
) {
    const [visible, setVisible] = useState(false);
    const caja = useRef(null);

    useEffect(() => {
        const formulario = caja.current?.closest('form');
        if (!formulario) return;

        const ocultar = () => setVisible(false);
        formulario.addEventListener('submit', ocultar);
        return () => formulario.removeEventListener('submit', ocultar);
    }, []);

    return (
        <div ref={caja} className={`relative ${className}`}>
            <TextInput
                {...props}
                ref={ref}
                type={visible ? 'text' : 'password'}
                // A la vista, que el teclado del celular no la "corrija".
                autoCapitalize="none"
                autoCorrect="off"
                spellCheck={false}
                className="block w-full pe-16"
            />
            <button
                type="button"
                onClick={() => setVisible((v) => !v)}
                aria-label={
                    visible ? 'Ocultar contraseña' : 'Mostrar contraseña'
                }
                className="absolute inset-y-0 end-0 flex w-14 items-center justify-center rounded-lg text-primario-700 hover:text-primario-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-acento-500"
            >
                <svg
                    aria-hidden="true"
                    className="h-7 w-7"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                >
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                    <circle cx="12" cy="12" r="3" />
                    {/* Tachado: la contraseña se está viendo. */}
                    {visible && <path d="M4 20 20 4" />}
                </svg>
            </button>
        </div>
    );
});
