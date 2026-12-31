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

const { colors } = resolveConfig(config).theme;
const paleta = Object.fromEntries(
    Object.entries(usados).map(([nombre, [color, tono]]) => [nombre, colors[color][tono]]),
);

const destino = process.argv[2] ?? fileURLToPath(new URL('../resources/pdf/paleta.json', import.meta.url));
writeFileSync(destino, `${JSON.stringify(paleta, null, 4)}\n`);
