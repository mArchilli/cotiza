/*
 * Lee el logo de resources/js/Components/ApplicationLogo.jsx y lo devuelve como
 * SVG, para que los íconos y offline.html salgan del mismo dibujo que la app.
 */
import { readFileSync } from 'node:fs';

const componente = readFileSync(
    new URL('../resources/js/Components/ApplicationLogo.jsx', import.meta.url),
    'utf8',
);

/** Atributos de JSX (strokeWidth) a atributos de SVG (stroke-width). */
const aSvg = (jsx) =>
    jsx
        .replace(/\{\/\*[\s\S]*?\*\/\}/g, '')
        .replace(/\bstroke(Width|Linecap|Linejoin)=/g, (_, parte) => `stroke-${parte.toLowerCase()}=`);

const entre = (desde, hasta) => {
    const inicio = componente.indexOf(desde);
    const fin = componente.indexOf(hasta, inicio + desde.length);

    if (inicio < 0 || fin < 0) {
        throw new Error(`No encontré "${desde}" … "${hasta}" en ApplicationLogo.jsx`);
    }

    return componente.slice(inicio + desde.length, fin);
};

/** La hoja de presupuesto, sin la palabra (dentro del viewBox 0 0 186 44). */
export const marca = aSvg(entre('{/* Marca */}', '{/* C o t i z á */}'));

/** El logotipo entero: marca y palabra. */
export const palabraCompleta = aSvg(entre('aria-label="Cotizá"\n        >', '</svg>'));
