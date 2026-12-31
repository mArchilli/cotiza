# Cotizá — contexto del proyecto

Documento para que cualquier persona o IA entienda el proyecto antes de tocar código. Actualizarlo al cerrar cada fase.

## Qué es

Cotizá es una app web para armar **presupuestos de obra en pesos argentinos** a partir de **preciarios oficiales**. Toda la interfaz va en **español rioplatense** (voseo).

## Stack

- Laravel 12 (PHP)
- Laravel Breeze (stack React) para la autenticación
- Inertia 2 + React 18, en **JavaScript (JSX), sin TypeScript**
- Tailwind CSS 3 (sin `@tailwindcss/forms`: traía colores propios)
- MySQL (los tests usan SQLite en memoria)
- Pest para tests, Pint para el estilo de PHP
- Vite para compilar los assets
- Framer Motion para animaciones

## Roles

| Rol | Quién es | Qué puede hacer |
| --- | --- | --- |
| `superadmin` | El dueño (**uno solo**) | Administra preciarios y cuentas de contratistas |
| `contratista` | Cliente que paga por el acceso | Arma presupuestos y ve **solo los suyos** |

- **No hay registro público**: las cuentas las crea el superadmin.
- Un usuario con `activo = false` no puede ingresar.

## Glosario

- **Preciario**: lista oficial de precios. Hoy hay dos, **"Obra"** y **"Fondo Compensador"**, con los mismos ítems y distintos precios. **El modelo de datos debe admitir más de dos.**
- **Versión de preciario**: cada carga de un Excel/CSV, con su **mes base**.
- **Rubro**: agrupación principal (ej. `1 TRABAJOS PREPARATORIOS`).
- **Ítem**: línea con código tipo `1.1` o `1.4`.
- **Subítem**: código de tres niveles (ej. `1.4.3`).
- **Subgrupo**: título sin código ni precio dentro de un ítem (ej. "GRIFERIAS").
- **Unidad**: `m2`, `ml`, `m3`, `u`, `nº`, `gl`, `rollo`, `dia`. `n°` y `nº` se normalizan a `nº`.

## Reglas de negocio

a. Cada presupuesto elige un preciario (switch Obra / Fondo Compensador) y toma de ahí el precio unitario de cada ítem.
b. Cualquier ítem puede tener un **precio unitario propio** que pisa al del preciario, o un **precio total directo** (sin cantidad × unitario).
c. Se pueden agregar **ítems libres** que no están en el preciario.
d. Total del ítem = cantidad × precio unitario.
e. **Ajuste global**: subir o bajar el total del presupuesto en % o en un monto fijo, repartido proporcionalmente en cada ítem. El redondeo sobrante lo absorbe el **último ítem** para que el total cierre exacto.
f. Cada presupuesto **guarda los precios del momento**: si se actualiza el preciario, los presupuestos existentes no cambian solos.
g. El superadmin sube Excel o CSV con precios nuevos. Antes de confirmar ve una **vista previa de cambios**: ítems nuevos, quitados, precios que cambian y códigos repetidos.
h. Desde cada presupuesto se puede **imprimir, exportar a PDF y a Excel**. Se guarda historial.

## Modelo de datos del catálogo

| Tabla | Modelo | Qué guarda |
| --- | --- | --- |
| `preciarios` | `Preciario` | `nombre`, `slug` único (`obra`, `fondo-compensador`), `descripcion`, `orden`, `activo` |
| `preciario_versiones` | `PreciarioVersion` | Una por cada carga: `preciario_id`, `mes_base`, `estado`, `nombre_archivo`, `cargada_por`, `confirmada_at`, `notas` |
| `rubros` | `Rubro` | `numero` único, `nombre`, `orden` |
| `items` | `Item` | `rubro_id`, `codigo` único, `clave_orden`, `tipo`, `designacion`, `unidad`, `subgrupo`, `orden` (posición en el Excel) |
| `item_precios` | `ItemPrecio` | `preciario_version_id`, `item_id`, `precio_unitario` decimal(18,4); único por versión e ítem |

- **Catálogo compartido:** `rubros` e `items` son los mismos para todos los preciarios. **Lo que cambia por preciario y versión es el precio** (`item_precios`). Un ítem sin fila de precio en una versión no existe en ese preciario.
- **Tipos de ítem** (`App\Enums\TipoItem`): `titulo` es un encabezado con código y sin precio ni unidad (ej. `12.1 DESAGÜES CLOACALES`); `partida` es la línea que se cotiza. `subgrupo` guarda los títulos sin código (ej. "GRIFERIAS").
- **Estados de versión** (`App\Enums\EstadoVersion`): `borrador`, `vigente`, `archivada`.
- **Una sola vigente por preciario.** Se cambia solo con `$version->marcarVigente()` (transacción que archiva la anterior y completa `confirmada_at`). La base lo refuerza con un índice único sobre la columna virtual `vigente_de`.
- **Precio vigente:** `$preciario->precioVigente($item)` devuelve un string decimal o `null`. La versión: `$preciario->versionVigente`.
- `mes_base` se guarda siempre como día 1 del mes.
- **`clave_orden`:** se calcula al guardar desde el código (`1.4.3` → `0001.0004.0003`); para listar en orden, `Item::ordenados()`. `insert()` y `upsert()` no disparan los eventos del modelo: ahí hay que completar la columna con `Item::claveOrden()` y la unidad con el normalizador.
- **Unidades:** `App\Support\NormalizadorUnidad::normalizar()` (recorta, pasa a minúsculas y unifica `n°`/`no`/`n º` → `nº`, `m²` → `m2`, `m³` → `m3`, `día` → `dia`). Una unidad desconocida se guarda igual. `Item` la aplica solo al asignar `unidad`.
- **Nada de floats para importes:** `decimal` en la base, strings en PHP y `bcmath` para operar y comparar. MySQL redondea sin avisar lo que pase de 4 decimales. En los tests (SQLite) los decimales son de punto flotante: la precisión de importes muy grandes solo se garantiza en MySQL.

## Datos de los preciarios (mes base septiembre 2026)

- Columnas: `RUBRO | ITEM | DESIGNACION | Unid. | Cant. | Precio Unitario | Precio Item | Precio Rubro | % incidencia`.
- Las filas de **rubro** tienen solo el número.
- Los **ítems** tienen código `x.y`.
- Los **subítems** tienen la columna RUBRO vacía y el número en ITEM: el código se arma `x.y.n`.
- En los rubros **7, 17 y 18** hay subítems que cuelgan directo del rubro (código `7.n`).
- Hojas a importar:
  - `PRESUPUESTO BASE` → preciario Obra
  - `PRESUPUESTO FDO COMP.` → preciario Fondo Compensador
- Particularidades actuales:
  - Fondo Compensador = Obra × 1,25, salvo el ítem `4.2.4`. (Es un dato observado, no una regla: los precios se importan, no se calculan.)
  - Fondo Compensador no tiene los ítems `10.7.16` a `10.7.26`.
  - Fondo Compensador repite el código `12.3.54`: **el importador debe detectarlo**.

## Diseño

- Original, **no** el look por defecto de Breeze/Tailwind.
- Azul petróleo profundo de base, naranja terracota para botones y totales, fondo crema claro.
- Responsive desde 360 px de ancho.

### Colores (regla fija)

- La paleta vive **solo** en `tailwind.config.js` y **reemplaza** la de Tailwind: `gray-*`, `indigo-*`, `red-*`, etc. no existen.
- Nombres semánticos, escala 50 a 950: `primario`, `acento`, `fondo`, `superficie`, `texto`, `exito`, `alerta`, `peligro` (más `white`, `black`, `transparent`, `current`).
- En componentes, páginas y vistas **no puede haber** colores en hex, rgb o hsl, ni estilos inline de color.
- Cambiar la paleta tiene que ser editar solo ese archivo.
- Contraste AA: texto blanco sobre `acento-600` o más oscuro. `acento-500` queda para anillos de foco, detalles y texto grande.

### Tipografías

- Títulos: **Bricolage Grotesque** (`font-titulo`; `h1` a `h3` la usan por defecto). Texto e interfaz: **Manrope** (`font-sans`).
- Se cargan desde fonts.bunny.net en `resources/views/app.blade.php` y en `errors/pagina.blade.php`.
- Importes: componente `Components/Importe.jsx` (números tabulares, alineado a la derecha).

### Animaciones

- Framer Motion, cortas (menos de 300 ms) y discretas.
- `MotionConfig reducedMotion="user"` envuelve la app. Las animaciones que no sean de posición, escala u opacidad (p. ej. altura) tienen que usar además `useReducedMotion`.
- Cambio de página: `Components/TransicionPagina.jsx` (ya incluido en los dos layouts, solo de entrada).
- Menú móvil, dropdown, modal y mensajes flash entran y salen con `AnimatePresence`.
- Mensajes flash: desde el servidor, `->with('exito', '...')` o `->with('error', '...')`.

### Importes y cantidades

- Siempre con `resources/js/lib/formato.js`: `formatPesos(valor)` y `formatNumero(valor, decimales)`.

## Cuentas

- **Nadie puede eliminar su propia cuenta**: `DELETE /profile` responde 403. Las bajas las hace el superadmin.

## Deploy

- Subdominio en hosting compartido de Hostinger.
- PHP 8.3 o superior en el servidor (en local hoy hay 8.2 y `composer.json` pide `^8.2`).
- **Sin queue workers**: nada puede depender de procesos en segundo plano.
- Los assets se compilan en local (`npm run build`).

## Forma de trabajo

- Por fases chicas.
- **La IA no commitea**: deja el cambio listo y propone el título del commit.
- Cada fase lleva sus tests Pest.
- Antes de cerrar: `php artisan test`, `vendor/bin/pint` y `npm run build`.

## Puesta en marcha local

1. `composer install` y `npm install`
2. Copiar `.env.example` a `.env`, crear la base MySQL `cotiza` y correr `php artisan key:generate`
3. Completar `SUPERADMIN_NAME`, `SUPERADMIN_EMAIL` y `SUPERADMIN_PASSWORD`
4. `php artisan migrate --seed`
5. `php artisan serve` y `npm run dev`

## Mapa del código

- Roles: `app/Enums/Rol.php`, `app/Models/User.php`
- Middleware: `VerificarRol` (alias `rol`, uso `rol:superadmin`) y `CerrarSesionSiInactivo`
- Login: `app/Http/Requests/Auth/LoginRequest.php`
- Superadmin: `database/seeders/SuperadminSeeder.php` + `config/cotiza.php`
- Catálogo: modelos en `app/Models/`, `app/Support/NormalizadorUnidad.php`, `database/seeders/PreciarioSeeder.php`
- Traducciones: `lang/es/` y `lang/es.json`
- Textos de pantalla: escritos directo en español en `resources/js/`
- Componentes de interfaz: `resources/js/Components/`; layouts en `resources/js/Layouts/`
- Páginas de error: `resources/views/errors/`

## Hoja de ruta

| # | Fase | Estado |
| --- | --- | --- |
| 1 | Base | Hecha |
| 2 | Diseño y login | Hecha |
| 3 | Catálogo | Hecha |
| 4 | Importador | Pendiente |
| 5 | Pantalla de carga con vista previa | Pendiente |
| 6 | Carga inicial | Pendiente |
| 7 | Contratistas | Pendiente |
| 8 | Presupuestos | Pendiente |
| 9 | Editor de ítems | Pendiente |
| 10 | Switch de preciario | Pendiente |
| 11 | Ajuste global | Pendiente |
| 12 | Imprimir y PDF | Pendiente |
| 13 | Excel | Pendiente |
| 14 | Deploy | Pendiente |
