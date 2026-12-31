/*
 * Parte de `npm run build`, después de Vite:
 *  - public/manifest.webmanifest, con los colores de tailwind.config.js
 *  - public/offline.html, la página sin conexión (sin JavaScript)
 *  - el número de versión de public/sw.js
 * Los tres se commitean: el servidor no necesita Node.
 */
import { createHash } from 'node:crypto';
import { readFileSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import resolveConfig from 'tailwindcss/resolveConfig.js';
import config from '../tailwind.config.js';
import { palabraCompleta } from './logo.js';

const { colors } = resolveConfig(config).theme;
const publico = (ruta) => fileURLToPath(new URL(`../public/${ruta}`, import.meta.url));

const icono = (nombre, lado, proposito = 'any') => ({
    src: `/iconos/${nombre}`,
    sizes: `${lado}x${lado}`,
    type: 'image/png',
    purpose: proposito,
});

const manifest = `${JSON.stringify(
    {
        id: '/dashboard',
        name: 'Cotizá',
        short_name: 'Cotizá',
        description: 'Armá presupuestos de obra en pesos con los preciarios oficiales.',
        lang: 'es-AR',
        dir: 'ltr',
        start_url: '/dashboard',
        scope: '/',
        display: 'standalone',
        theme_color: colors.primario[800],
        background_color: colors.fondo[50],
        icons: [
            icono('icono-192.png', 192),
            icono('icono-512.png', 512),
            icono('icono-maskable-512.png', 512, 'maskable'),
        ],
    },
    null,
    4,
)}\n`;

const offline = `<!DOCTYPE html>
<html lang="es-AR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="${colors.primario[800]}">
<title>Sin conexión - Cotizá</title>
<link href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700|manrope:400,500,600,700&display=swap" rel="stylesheet" crossorigin="anonymous">
<style>
html { font-size: 100%; }
body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.25rem; box-sizing: border-box; background: ${colors.fondo[50]}; color: ${colors.texto[900]}; font-family: Manrope, system-ui, sans-serif; font-size: 1.125rem; line-height: 1.6; text-align: center; }
main { width: 100%; max-width: 28rem; box-sizing: border-box; padding: 2rem 1.5rem; background: ${colors.superficie[50]}; border: 1px solid ${colors.superficie[300]}; border-radius: 0.75rem; }
svg { display: block; width: 100%; max-width: 13rem; height: auto; margin: 0 auto 1.5rem; color: ${colors.primario[800]}; }
h1 { margin: 0; font-family: "Bricolage Grotesque", system-ui, sans-serif; font-size: 1.625rem; line-height: 1.3; }
p { margin: 0.75rem 0 0; }
a { display: flex; align-items: center; justify-content: center; min-height: 3.5rem; margin-top: 1.5rem; padding: 0 1.25rem; border-radius: 0.5rem; background: ${colors.acento[600]}; color: ${colors.white}; font-size: 1.25rem; font-weight: 700; text-decoration: none; }
.franja { position: fixed; top: 0; left: 0; right: 0; height: env(safe-area-inset-top); background: ${colors.primario[800]}; }
a:focus-visible { outline: 3px solid ${colors.acento[500]}; outline-offset: 3px; }
</style>
</head>
<body>
<div class="franja" aria-hidden="true"></div>
<main>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 186 44" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Cotizá">${palabraCompleta.replace(/\s*\n\s*/g, '')}</svg>
<h1>No hay conexión a internet</h1>
<p>Cotizá necesita internet para cargar tus presupuestos. Revisá la conexión y tocá Reintentar.</p>
<!-- Sin JavaScript: un enlace vacío vuelve a pedir la dirección en la que estás. -->
<a href="">Reintentar</a>
</main>
</body>
</html>
`;

writeFileSync(publico('manifest.webmanifest'), manifest);
writeFileSync(publico('offline.html'), offline);

/*
 * La versión sale de todo lo que el service worker puede guardar: si cambia
 * algo, cambia el número y al activarse borra la caché anterior.
 */
const huella = createHash('sha256');
for (const archivo of [
    'build/manifest.json',
    'manifest.webmanifest',
    'offline.html',
    'iconos/icono-192.png',
    'iconos/icono-512.png',
    'iconos/icono-maskable-512.png',
    'iconos/apple-touch-icon.png',
    'iconos/favicon.png',
]) {
    huella.update(readFileSync(publico(archivo)));
}
const version = huella.digest('hex').slice(0, 12);

const sw = readFileSync(publico('sw.js'), 'utf8');
const linea = /^const VERSION = '[^']*';$/m;
if (!linea.test(sw)) {
    throw new Error("public/sw.js no tiene la línea const VERSION = '...';");
}
writeFileSync(publico('sw.js'), sw.replace(linea, `const VERSION = '${version}';`));

console.log(`PWA: manifest, offline.html y sw.js (versión ${version})`);
