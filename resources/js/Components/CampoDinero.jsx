import { forwardRef } from 'react';
import CampoNumero from './CampoNumero';

/** Un importe en pesos: hasta 2 decimales. */
export default forwardRef(function CampoDinero(props, ref) {
    return <CampoNumero {...props} decimales={2} ref={ref} />;
});
