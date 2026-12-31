/*
 * Genera los íconos de la app en public/iconos/ (y public/favicon.ico) a partir
 * del logo y de los colores de tailwind.config.js. Se corre a mano con
 * `npm run iconos` cuando cambia el logo o la paleta; los PNG se commitean.
 */
import { mkdirSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import sharp from 'sharp';
import resolveConfig from 'tailwindcss/resolveConfig.js';
import config from '../tailwind.config.js';
import { marca } from './logo.js';

const { colors } = resolveConfig(config).theme;
const publico = (ruta) => fileURLToPath(new URL(`../public/${ruta}`, import.meta.url));

/*
 * La marca ocupa de x=1.25 a 34.75 y de y=4.25 a 41.75 (contando el trazo):
 * su centro es (18, 23) y su alto, 37.5.
 *
 * alto: qué parte del lado del ícono ocupa la marca. radio: esquinas del fondo.
 */
const dibujo = (lado, { alto, radio }) => {
    const escala = (lado * alto) / 37.5;

    return Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="${lado}" height="${lado}">
        <rect width="${lado}" height="${lado}" rx="${lado * radio}" fill="${colors.primario[800]}"/>
        <g transform="translate(${lado / 2} ${lado / 2}) scale(${escala}) translate(-18 -23)"
            fill="none" stroke="${colors.fondo[50]}" color="${colors.fondo[50]}"
            stroke-width="5" stroke-linecap="round" stroke-linejoin="round">${marca}</g>
    </svg>`);
};

const png = (lado, opciones) => sharp(dibujo(lado, opciones)).png().toBuffer();

// Ícono normal: esquinas redondeadas y transparentes.
const normal = { alto: 0.7, radio: 0.22 };
/*
 * Maskable: el sistema recorta con la forma que quiera, así que el fondo llega a
 * los bordes y el dibujo queda dentro del círculo seguro (80 % del lado).
 */
const maskable = { alto: 0.52, radio: 0 };
// iPhone redondea solo y no admite transparencia.
const apple = { alto: 0.66, radio: 0 };
// En la pestaña se ve chiquito: la marca ocupa casi todo.
const favicon = { alto: 0.82, radio: 0.18 };

mkdirSync(publico('iconos'), { recursive: true });

for (const [nombre, lado, opciones] of [
    ['icono-192.png', 192, normal],
    ['icono-512.png', 512, normal],
    ['icono-maskable-512.png', 512, maskable],
    ['apple-touch-icon.png', 180, apple],
    ['favicon.png', 48, favicon],
]) {
    writeFileSync(publico(`iconos/${nombre}`), await png(lado, opciones));
}

// favicon.ico (el que los navegadores piden solos): un PNG con encabezado ICO.
const imagen = await png(48, favicon);
const encabezado = Buffer.alloc(22);
encabezado.writeUInt16LE(1, 2); // tipo: ícono
encabezado.writeUInt16LE(1, 4); // una imagen
encabezado.writeUInt8(48, 6); // ancho
encabezado.writeUInt8(48, 7); // alto
encabezado.writeUInt16LE(1, 10); // planos
encabezado.writeUInt16LE(32, 12); // bits por píxel
encabezado.writeUInt32LE(imagen.length, 14);
encabezado.writeUInt32LE(22, 18); // dónde empieza la imagen
writeFileSync(publico('favicon.ico'), Buffer.concat([encabezado, imagen]));

console.log('Íconos generados en public/iconos/ y public/favicon.ico');
