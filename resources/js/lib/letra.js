import { useState } from 'react';

// La preferencia queda en este navegador. resources/views/partials/letra.blade.php
// la aplica al cargar.
const CLAVE = 'cotiza-letra';
const CLASE = 'letra-grande';

export function useLetraGrande() {
    const [grande, setGrande] = useState(() =>
        document.documentElement.classList.contains(CLASE),
    );

    const cambiar = () => {
        const nueva = !grande;
        document.documentElement.classList.toggle(CLASE, nueva);
        setGrande(nueva);

        try {
            localStorage.setItem(CLAVE, nueva ? 'grande' : 'normal');
        } catch {
            // Sin almacenamiento (modo privado): vale hasta recargar.
        }
    };

    return [grande, cambiar];
}
