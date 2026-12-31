/*
 * Las mismas cuentas que App\Exportacion\ColorDocumento, para avisar antes de
 * guardar. El que decide es el servidor.
 */
const canales = (color) =>
    [1, 3, 5].map((i) => parseInt(color.slice(i, i + 2), 16) / 255);

const luminancia = (color) => {
    const [r, g, b] = canales(color).map((c) =>
        c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4,
    );

    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};

/** Relación de contraste de WCAG, de 1 a 21. */
export function contraste(uno, otro) {
    const [mayor, menor] = [luminancia(uno), luminancia(otro)].sort(
        (a, b) => b - a,
    );

    return (mayor + 0.05) / (menor + 0.05);
}

/** La letra (clara u oscura) que mejor se lee sobre el color; null si ninguna llega a 4,5. */
export function letraPara(color, clara, oscura) {
    const conClara = contraste(color, clara);
    const conOscura = contraste(color, oscura);

    if (Math.max(conClara, conOscura) < 4.5) return null;

    return conClara >= conOscura ? clara : oscura;
}
