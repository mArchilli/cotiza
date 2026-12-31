import { alEscribir } from '@/lib/formato';
import { forwardRef } from 'react';
import TextInput from './TextInput';

/**
 * Campo de número en formato argentino: pone los puntos de miles mientras se
 * escribe. `value` es el texto que se ve y `onChange` lo recibe ya armado; para
 * mandarlo al servidor, normalizarNumero().
 */
export default forwardRef(function CampoNumero(
    { decimales = 4, value, onChange, ...props },
    ref,
) {
    const cambiar = (e) => {
        const campo = e.target;
        const { texto, cursor } = alEscribir(
            value,
            campo.value,
            campo.selectionStart,
            decimales,
            e.nativeEvent.inputType === 'deleteContentForward',
        );

        // Se escribe acá mismo para poder dejar el cursor en su lugar.
        campo.value = texto;
        campo.setSelectionRange(cursor, cursor);
        onChange(texto);
    };

    return (
        <TextInput
            enterKeyHint="done"
            {...props}
            ref={ref}
            inputMode="decimal"
            autoComplete="off"
            value={value}
            onChange={cambiar}
        />
    );
});
