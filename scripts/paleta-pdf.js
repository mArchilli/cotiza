/*
 * Exporta los colores que usan el PDF y el Excel a resources/pdf/paleta.json.
 * La paleta vive solo en tailwind.config.js. Corre dentro de `npm run build`;
 * el JSON se commitea para que el servidor no necesite Node.
 */
import { writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import resolveConfig from 'tailwindcss/resolveConfig.js';
import config from '../tailwind.config.js';

// Nombre en la plantilla => color de Tailwind.
const usados = {
    texto: ['texto', 900],
    secundario: ['texto', 600],
    borde: ['superficie', 400],
    bordeSuave: ['superficie', 300],
    marca: ['primario', 800],
    fondoRubro: ['primario', 50],
};

// Los que se ofrecen como botones en "Color de sus PDF".
const sugeridos = [
    ['Azul petróleo', 'primario', 800],
    ['Turquesa', 'primario', 600],
    ['Terracota', 'acento', 600],
    ['Verde', 'exito', 700],
    ['Bordó', 'peligro', 800],
    ['Marrón', 'fondo', 800],
    ['Gris oscuro', 'superficie', 800],
    ['Amarillo', 'alerta', 300],
];

const { colors } = resolveConfig(config).theme;
const paleta = {
    ...Object.fromEntries(
        Object.entries(usados).map(([nombre, [color, tono]]) => [nombre, colors[color][tono]]),
    ),
    blanco: colors.white,
    sugeridos: sugeridos.map(([nombre, color, tono]) => ({ nombre, color: colors[color][tono] })),
};

const destino = process.argv[2] ?? fileURLToPath(new URL('../resources/pdf/paleta.json', import.meta.url));
writeFileSync(destino, `${JSON.stringify(paleta, null, 4)}\n`);
