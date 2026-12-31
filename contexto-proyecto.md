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
- **Unidad**: `m2`, `ml`, `m3`, `u`, `nº`, `gl`, `rollo`, `dia`, `mes`. `n°` y `nº` se normalizan a `nº`.

## Reglas de negocio

Hay dos formas de armar un presupuesto (ver "Los dos modos"): con preciario o cargado a mano. Las reglas a, b, c, f y g son del modo con preciario; el resto vale para los dos.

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

## Presupuestos

### Modelo

| Tabla | Modelo | Qué guarda |
| --- | --- | --- |
| `presupuestos` | `Presupuesto` | `user_id` (dueño), `numero`, `modo` (`preciario` o `manual`), encabezado (`escuela`, `localidad`, `fecha`), `preciario_id` y `preciario_version_id` (null solo a mano), `estado`, `aprobado_at`, `emisor_empresa`, `emisor_nombre`, `emisor_color`, `ajuste_tipo`, `ajuste_valor`, `subtotal` (sin ajuste), `total_obra`, `honorarios_tipo`, `honorarios_valor`, `honorarios_importe`, `total` (general), `duplicado_de_id`, `deleted_at` |
| `presupuesto_items` | `PresupuestoItem` | `item_id` (null = ítem libre), `rubro_id` (null = "Otros"), `codigo`, `designacion`, `unidad`, `cantidad`, `modo_precio`, `precio_unitario_preciario`, `precio_unitario_manual`, `total_manual`, `importe_base`, `importe_final`, `orden`, `revisar_precio` |

- **Datos opcionales:** `direccion_establecimiento` (hasta 255) y `plazo_obra` (texto libre, hasta 100). Se muestran en la ficha, el documento, el PDF y el Excel **solo si están cargados**; duplicar los copia.
- **Encabezado:** `escuela`, `localidad` y `fecha`, las tres obligatorias (la fecha viene precargada con hoy) más el switch Obra / Fondo Compensador al crear. El listado busca por escuela o localidad y la copia se llama "Copia de <escuela>".
- **"+ Nuevo presupuesto"** está en la barra superior para todos, incluido el superadmin.
- **`numero`:** correlativo por usuario, se muestra como `P-0001`. Los borrados conservan el suyo.
- **Versión:** al crear queda la vigente de ese momento. Editar o duplicar no la cambian; solo el switch de la ficha o "Actualizar precios".
- **Copias del catálogo:** cada ítem copia código, designación, unidad y precio al agregarse. Si el catálogo o el preciario cambian, el presupuesto no cambia.
- **Borrado lógico** (`softDeletes`).
- Los totales están **cacheados**: después de tocar ítems o ajuste hay que llamar a `CalculadoraPresupuesto::recalcular()`.

### Los dos modos (`App\Enums\ModoPresupuesto`)

Al crear se pregunta primero **"Con preciario"** o **"Cargar todo a mano"**, y después los datos de siempre. **El modo no se cambia**; duplicar lo conserva. Los presupuestos anteriores a la fase 16f quedaron en `preciario`. `$presupuesto->esManual()` distingue.

| | Con preciario | A mano |
| --- | --- | --- |
| Preciario y versión | Obligatorios | Null |
| Ficha | `Pages/Presupuestos/Ver.jsx` | `Pages/Presupuestos/VerManual.jsx` |
| Carga | Buscador e "ítem que no está en la lista" | Formulario de 4 campos, con precio por unidad o total |
| Lista | Agrupada por rubro, orden por código | Numerada 1, 2, 3…, orden propio (Subir y Bajar) |
| Cambiar precio, cambiar preciario, actualizar precios, revisar precio | Sí | No |
| Documento, PDF y Excel | Rubros, incidencia, preciario y mes base | Tabla simple: N°, Descripción, Unidad, Cantidad, Precio unitario, Importe |
| Listado | Insignia del preciario | Insignia "A mano" (también en el filtro, `?preciario=a-mano`) |

Iguales en los dos: datos, vista previa, ajuste, honorarios, aprobación, emisor fijo, totales, PDF, Excel, compartir, avisos sin conexión y "Terminar presupuesto".

**Cómo se guarda un ítem a mano** (`presupuesto_items`): `item_id`, `rubro_id` y `codigo` en null; `designacion`, `unidad` (texto libre, pasa por `NormalizadorUnidad`) y `cantidad`; el número sale de `orden`. El precio se escribe de una de dos formas, y la otra columna queda en null:

| Elección en pantalla | `modo_precio` | Se guarda | El total del ítem | El otro valor que se muestra |
| --- | --- | --- | --- | --- |
| "Precio por unidad" | `unitario_manual` | `precio_unitario_manual` | cantidad × unitario, a 2 decimales | "Total del ítem: $ X" |
| "Precio total del ítem" | `total_manual` | `total_manual` | el escrito | "$ X por unidad" (total / cantidad, no se guarda) |

- El total lo calcula **siempre** `CalculadoraPresupuesto`, nunca el navegador. Para verlo antes de agregar, el formulario pide `GET items/manual/cuenta` (no guarda nada; espera 300 ms). Sin conexión no se muestra.
- El formulario elige primero la forma (dos botones) y la recuerda en `localStorage` (`cotiza-precio-manual`). Por defecto, "Precio total del ítem".
- **Cambiar de forma** ("Cambiar a precio por unidad" / "Cambiar a precio total", en cada fila) manda solo `modo_precio` y **conserva el total del ítem**: el unitario pasa a ser total / cantidad, o el total pasa a ser cantidad × unitario (`EditorItems::actualizarManual`).
- Para que la división no cambie el total, `precio_unitario_manual` es `decimal(24,10)`. En pantalla se ven 2 decimales y **un precio que no se tocó no se vuelve a mandar**. La migración que amplió la columna solo se revierte si ningún precio usa más de 4 decimales.
- PDF, Excel y documento no cambian: cantidad, precio unitario e importe finales.

- Los cuatro datos son obligatorios: cantidad mayor que 0 (hasta 4 decimales) y precio no negativo (hasta 2, por unidad o total). `ItemManualRequest` y `problemaDe()` (`Editor/FormularioItemManual.jsx`) tienen los mismos mensajes.
- Rutas del dueño: `POST items/manual`, `PATCH items/{item}/manual` (solo lo que cambió), `PATCH items/{item}/posicion` (la posición de destino, así repetirlo no mueve dos veces) y `DELETE items/{item}`, compartida.
- **Middleware `solo-modo:preciario|manual`:** las rutas de un modo rechazan presupuestos del otro (422 con el motivo; en formularios, mensaje flash). A otra persona le sigue dando 403. Una ruta nueva que dependa del modo lo necesita.
- Con algo escrito que no se puede guardar, "Terminar presupuesto" lleva a esa fila.
- La migración del modo se puede revertir solo si no hay presupuestos a mano.

### Cálculo (`App\Presupuestos\CalculadoraPresupuesto`)

- Modos de precio (`ModoPrecio`): `preciario`, `unitario_manual` (pisa al del preciario) y `total_manual` (sin cantidad × unitario).
- Importe base = cantidad × unitario efectivo, a 2 decimales (la mitad hacia arriba). Sin cantidad o sin precio es 0.
- Subtotal = suma de importes base.
- **Ajuste global** (`TipoAjuste`): `porcentaje` → `subtotal × (1 + %/100)`; `monto` → `subtotal + monto`. Cada ítem se escala por `total objetivo / subtotal` y se redondea; la diferencia la absorbe el último ítem con importe (uno en $ 0 sigue en $ 0 y ninguno queda negativo).
- Errores (`ErrorCalculo`): ajuste por monto con subtotal 0, o total negativo.

**Orden del cálculo:**

1. Importe base de cada ítem.
2. Ajuste global, repartido **solo entre los ítems**.
3. `total_obra` = suma de los importes finales.
4. Honorarios del representante técnico: `porcentaje` sobre `total_obra` (a 2 decimales) o el monto fijo.
5. `total` (general) = `total_obra` + `honorarios_importe`.

Ejemplo del ajuste: tres ítems de $ 33,33 (subtotal $ 99,99) con +20 %. Total objetivo $ 119,99. Cada uno escalado da $ 40,00, que sumarían $ 120,00: quedan **$ 40,00, $ 40,00 y $ 39,99**.

Ejemplo completo: subtotal $ 1.000.000,00, ajuste +10 % y honorarios 12,5 %.

| Paso | Importe |
| --- | --- |
| Subtotal (sin ajuste) | $ 1.000.000,00 |
| Total de obra (+10 %) | $ 1.100.000,00 |
| Honorarios (12,5 % de $ 1.100.000,00) | $ 137.500,00 |
| **Total general** | **$ 1.237.500,00** |

Con un monto fijo de $ 150.000,00 en lugar del porcentaje, el total general es $ 1.250.000,00.

### Honorarios del representante técnico (`HonorariosPresupuesto`)

- Opcionales en cada presupuesto (`TipoHonorarios`: `porcentaje` de 0 a 100, o `monto` no negativo).
- En la vista previa, panel plegado con "No incluir", "Porcentaje" y "Monto fijo". `GET honorarios` calcula sin guardar, `POST honorarios` aplica y `DELETE honorarios` quita. Solo el dueño y en borrador.
- Cambiar ítems, ajuste, preciario o precios recalcula los honorarios en porcentaje; el monto fijo no cambia. Duplicar los copia.
- La barra del total de la ficha muestra el total general y, si hay honorarios, "Incluye honorarios del representante técnico: $ X".
- La incidencia de cada rubro es sobre `total_obra`: los honorarios no son un rubro.
- Con honorarios, lo que el ajuste sube o baja se nombra "Total de obra" ("Total de obra subido 10 %").

### Búsqueda en el catálogo

- `GET /presupuestos/{presupuesto}/catalogo?q=` (`BuscadorCatalogo`): responde JSON, solo al dueño, con límite de **90 pedidos por minuto** por usuario.
- Solo partidas, mínimo 2 caracteres, máximo 15. Números y puntos (`12.3`) buscan por **comienzo de código** (el exacto primero); cualquier otra cosa busca en la designación **todas las palabras, en cualquier orden, sin mayúsculas ni tildes** (se compara en PHP para no depender de la base).
- El precio es el de la versión **de ese presupuesto** (`null` si no tiene) y se marca lo ya agregado.
- En pantalla (`Editor/BuscadorItems.jsx`): espera **350 ms** sin escribir, desde **2 caracteres**, y **cancela el pedido anterior** (`AbortController`). Flechas, Enter, Esc y clic (ver "Buscador de ítems en el celular"). Al agregar, el foco va a la cantidad de la fila; si ya estaba, no se duplica y va a la fila existente.

### Editor de ítems

Del modo con preciario; el de a mano está en "Los dos modos". Los dos comparten `Editor/DatosPresupuesto.jsx`, `Editor/BarraTotal.jsx` (total y terminar), `Editor/useGuardado.js` y `OtrasOpciones.jsx`.

- En la ficha: guía de pasos (1 Datos, 2 Ítems, 3 Revisar y terminar), tarjeta de datos con los botones "Obra" / "Fondo Compensador", buscador e ítems agrupados por rubro con subtotal (orden por `clave_orden`; los libres al final de su rubro, "Otros" al final). En celular y tablet cada ítem es una tarjeta; desde 1280 px, tabla. La barra del total muestra el ajuste aplicado ("Total subido 20 %"); se cambia solo en la vista previa.
- **Nombres de los modos en pantalla** (`Pages/Presupuestos/modos.js`): `preciario` = "Precio de la lista", `unitario_manual` = "Mi precio por unidad", `total_manual` = "Precio total del ítem". El precio se cambia en la hoja "Cambiar precio" (`Editor/HojaPrecio.jsx`), que guarda al tocar "Listo".
- Endpoints JSON del dueño (`PresupuestoItemController` → `EditorItems`): `POST items`, `POST items/libre`, `PATCH items/{item}`, `DELETE items/{item}`. Cada cambio bloquea el presupuesto, recalcula y devuelve **todos los rubros y totales** (`FichaPresupuesto`).
- **Guardado automático** (`Editor/useGuardado.js`): la cantidad se guarda al salir del campo o tras **600 ms** sin escribir, de a un pedido por vez, con aviso "Guardando…" / "Guardado" / "No se pudo guardar, probá de nuevo".
- Un ítem **sin precio o con precio 0** en el preciario entra en "Mi precio por unidad" con un aviso.
- **Ítems libres:** el botón es "Agregar ítem que no está en la lista" (formulario en 3 pasos). Sin código (se muestran como "Agregado a mano"), con mi precio por unidad o precio total del ítem, obligatorio al crearlos. La designación, la unidad y el rubro no se editan después: se quita y se vuelve a cargar.
- **Números:** se escriben `1.234,56` o `1234.56` (`parseNumeroAR` en JS, `App\Support\NumeroAR` en PHP, mismas reglas). Ojo: `1.500` es **mil quinientos**. El servidor acepta cantidad y precio unitario hasta 4 decimales y precio total hasta 2, nunca negativos; en pantalla los precios se escriben con 2. Los campos son `CampoDinero` y `CampoNumero` (ver "Campos de dinero y de cantidad").

### Cambio de preciario y actualización de precios (`App\Presupuestos\CambiadorPreciario`)

- **Cambiar de preciario** (switch Obra / Fondo Compensador de la ficha) pasa a la versión vigente del otro. **Actualizar precios** pasa a la vigente del mismo, cuando no es la que usa (la ficha lo avisa arriba). En "Editar datos" el preciario es solo lectura.
- Las dos cosas muestran una **vista previa** (no escribe nada) y aplican en una transacción que recalcula. Si la vigente cambió entre la vista previa y la confirmación, no se aplica.

| Ítem | Qué pasa |
| --- | --- |
| Precio de la lista, con precio > 0 en el destino | Toma el precio nuevo |
| Precio de la lista, sin precio o con precio 0 | Pasa a "Mi precio por unidad" con el precio que tenía, con `revisar_precio` |
| Precio propio o precio final directo | Mismos importes; solo cambia la referencia `precio_unitario_preciario` (null si no está) |
| Libre | Sin cambios |

- El **ajuste global** se conserva (mismo porcentaje o mismo monto). Si con los precios nuevos deja el total en negativo, se informa el error y no se aplica.
- Sin versión vigente en el destino hay un error. Un preciario desactivado no se puede elegir, pero quien ya lo usa puede actualizarlo.
- **`revisar_precio`:** la fila muestra un aviso y arriba de la lista hay un contador que lleva al primero. Se apaga al editar el precio, cambiar el modo, volver a "Precio de la lista" o con **"Está bien así"** (`POST items/{item}/revisado`, no toca nada más). Cambiar la cantidad no alcanza. Volver al preciario anterior **no** devuelve el ítem solo a modo preciario.
- Rutas, solo para el dueño: `GET presupuestos/{presupuesto}/preciario/vista-previa` (JSON) y `POST presupuestos/{presupuesto}/preciario`.

### Terminar presupuesto

- La barra fija de abajo muestra el total y el botón **"Terminar presupuesto"** (la única acción principal de la ficha).
- Antes espera a que termine el guardado. Si hay ítems sin cantidad (salvo "Precio total del ítem"), con importe 0 o para revisar, o el presupuesto está vacío, muestra "Antes de terminar…" con "Ir al ítem", "Terminar igual" y "Volver". Si no hay problemas, va directo.
- Lleva a `/presupuestos/{id}/vista-previa` (solo el dueño).

### Estados y flujo

**Armar → Terminar → Vista previa → (ajustar) → Aprobar.** "Editar" lo devuelve a borrador.

| Estado (`EstadoPresupuesto`) | Qué se puede hacer |
| --- | --- |
| `borrador` (al crear y al duplicar) | Todo |
| `aprobado` (con `aprobado_at`) | Verlo, imprimirlo, copiarlo, eliminarlo y volverlo a borrador |

- **El bloqueo vive en un solo lugar:** `PresupuestoPolicy::update` responde **423** si está aprobado. Todo lo que escriba en un presupuesto tiene que autorizar con `update`. `bootstrap/app.php` convierte el 423 de un formulario en mensaje flash; los pedidos JSON reciben `message`. Los servicios que bloquean la fila (`EditorItems`, `CambiadorPreciario`, `AjustePresupuesto`, `AprobacionPresupuesto`) vuelven a autorizar ya bloqueada.
- Aprobar (`POST aprobar`) exige al menos un ítem y manda el total general que se vio: si cambió, no aprueba. Volver a borrador es `POST reabrir` (permiso `reabrir`) y borra `aprobado_at`.
- **El emisor queda fijo al aprobar:** se guardan la empresa, el nombre y el color del PDF de ese momento (`emisor_*`); al volver a borrador (o al copiar) quedan vacíos. `Presupuesto::emisor()` decide cuáles usar: los guardados si está aprobado, los del usuario si está en borrador.
- La ficha de un aprobado es otra página (`Pages/Presupuestos/Aprobado.jsx`), de solo lectura. El listado muestra el estado y filtra por él.

### Subir o bajar el total (`AjustePresupuesto`)

- En la vista previa, plegado: por porcentaje o por monto, y "Subir" o "Bajar" (nunca se pide el signo). `GET ajuste` calcula cómo quedaría sin guardar, `POST ajuste` aplica y `DELETE ajuste` quita.
- Se calcula siempre sobre el total **sin** ajuste: uno nuevo reemplaza al anterior.
- No se acepta sin importes (subtotal 0) ni si deja el total en negativo. Con un ajuste por monto aplicado, el editor también rechaza quitar importes que dejarían el total en negativo: hay que quitar antes el ajuste.

### Documento del presupuesto

- Datos: `App\Presupuestos\DocumentoPresupuesto`. Pantalla: `Components/DocumentoPresupuesto.jsx`. La fase 13 (PDF y Excel) tiene que usar los mismos datos.
- **Muestra los precios finales, con el ajuste ya repartido en cada ítem. No hay línea de "ajuste".**
- A mano: `manual` en true, `rubros` vacío y los ítems en `items` con su `numero`; `preciario` y `mesBase` en null. Lo que se cambie en una tabla hay que mirarlo en los dos modos.
- **Arriba va quien lo emite:** la empresa y, chico debajo, el nombre de la persona (`emisor` y `emisorPersona`); sin empresa, el nombre solo y destacado. La empresa de un contratista la carga el superadmin; la propia, desde "Mi perfil".
- En borrador salen los datos actuales del usuario; aprobado, los que se guardaron al aprobar.
- **Después de los rubros**, con honorarios: "Total de obra", "Honorarios del representante técnico (N %)" (el porcentaje solo si es en %) y "Total general" destacado, con el total en letras sobre el total general. Sin honorarios (o en $ 0), solo "Total".
- Con ajuste (o precio total del ítem), el precio unitario es importe final / cantidad a 2 decimales: cantidad × unitario puede diferir del importe en centavos. El importe es el que vale.
- Incidencia por rubro: 2 decimales y suma 100 exacto (reparto por mayor resto).
- Total en letras: `App\Support\NumeroEnLetras`.
- Desde 1024 px y en papel es una tabla; en celular, cada rubro es un bloque con su lista.
- **Impresión** (`@media print` en `app.css`): A4 con 15 mm de margen, letra de 10 pt aunque esté "Letra más grande", encabezado de tabla repetido en cada hoja y filas sin cortar. Lo que no va al papel (menú, botones, avisos, panel) lleva `print:hidden`.

### Privacidad

- Cada usuario ve, edita, duplica y elimina **solo sus presupuestos** (`PresupuestoPolicy`), incluido el superadmin.
- El superadmin no abre los de los contratistas: en la ficha de cada uno solo ve **la cantidad**.
- Un contratista desactivado conserva sus presupuestos.

### PDF, Excel y compartir (`app/Exportacion/`)

- **Una sola fuente:** pantalla, PDF y Excel salen de `DocumentoPresupuesto`. Ningún formato recalcula nada. El PHP escribe los importes con `App\Support\Formato` (mismas reglas que `formato.js`).
- `GET presupuestos/{id}/pdf` (inline; `?descargar=1` lo baja) y `GET presupuestos/{id}/excel`. Solo el dueño y solo aprobados (permiso `exportar`): en borrador responde **409** con el motivo.
- Nombre: "Presupuesto P-0001 - <escuela>.pdf" o ".xlsx" (`NombreArchivo` saca los caracteres que rompen nombres de archivo).
- Los límites se suben solo en esas rutas (512 MB y 120 s). Con 300 ítems, en local: PDF 2 s y 130 MB de pico; Excel 1,5 s.

**PDF** (`PdfPresupuesto`, `resources/views/pdf/`): `barryvdh/laravel-dompdf`, PHP puro. A4, DejaVu Sans, encabezado de tabla repetido y "Hoja X de Y" (se escribe sobre el lienzo, sin PHP dentro de la plantilla).

- DomPDF no entiende flexbox ni variables de CSS: solo tablas y CSS simple.
- Para que el título de un rubro o su subtotal no queden solos en una hoja, van en una tabla anidada con su primer o último ítem. Esa tabla necesita una primera fila vacía que fije los anchos.
- La plantilla y `DocumentoPresupuesto.jsx` son independientes: un cambio de contenido va en los dos (y en `ExcelPresupuesto`).

### Color del PDF por usuario (excepción a la regla de colores)

`users.color_pdf` (`#RRGGBB`, vacío = `marca` de la paleta) es **un dato del usuario, no del diseño**. Nunca se escribe en un componente: `App\Exportacion\ColorDocumento` arma `principal`, `letra` y `suave` dentro del documento, y la pantalla los recibe como **variables CSS** (`--pdf`, `--pdf-letra`, `--pdf-suave`); el PDF y el Excel los usan directo.

- **Se aplica a:** la franja con la empresa, los títulos de columna, las filas de rubro (fondo suave), las líneas y el total.
- **Letra:** blanco o `texto` de la paleta, el que más contraste. Si ninguno llega a 4,5:1 se rechaza (`App\Rules\ColorLegible`; la misma cuenta en `lib/contraste.js` para avisar antes).
- Se elige en el alta y edición de contratistas y en el "Mi perfil" del superadmin (`Components/CampoColorPdf.jsx`). Los 8 sugeridos salen de la paleta en el build.
- Al imprimir, `.documento` fuerza los fondos (`print-color-adjust: exact`).

**Colores del PDF y el Excel:** `scripts/paleta-pdf.js` los lee de `tailwind.config.js` y escribe `resources/pdf/paleta.json`. Corre dentro de `npm run build`; el JSON **se commitea** (el servidor no necesita Node). Un color nuevo se agrega en el script.

**Excel** (`ExcelPresupuesto`, PhpSpreadsheet): hoja "Presupuesto", encabezado de tabla fijo, impresión A4 con el encabezado repetido.

- **Importes, subtotales y total van como valores, no como fórmulas.** Con ajuste, el unitario mostrado es importe / cantidad redondeado: una fórmula daría centavos distintos del documento aprobado. Coincide al centavo con el PDF.
- Todo el texto se escribe como texto: una designación que empiece con "=" no es una fórmula.
- Al pie: "Importes según presupuesto aprobado el <fecha>".
- **Los totales van dos veces:** un resumen debajo del encabezado (así se ve en la primera hoja) y el bloque del final, en filas seguidas. Con honorarios, "Total de obra", "Honorarios…" y "Total general"; sin honorarios, solo "Total". El PDF no lleva el resumen.

**Compartir** (`Pages/Presupuestos/Exportar.jsx`, en la ficha y la vista previa de un aprobado):

- El PDF se baja **apenas se abre la pantalla** y queda como `File` ("Preparando el PDF…"), para llamar a `navigator.share` dentro del mismo toque (lo exige Safari en iPhone).
- Cancelar el menú no muestra error. Si el menú no se abre, se sugiere "Descargar PDF".
- Si no se pueden compartir archivos (Firefox, navegadores viejos o página sin HTTPS), el botón principal es "Descargar PDF". Si falla la preparación, "Probar de nuevo".
- **Compartir archivos necesita HTTPS.** En local, desde el celular por la IP de la PC, no funciona; en Hostinger sí. En la PC, `localhost` cuenta como seguro.

## Datos de los preciarios (mes base septiembre 2026)

- Columnas: `RUBRO | ITEM | DESIGNACION | Unid. | Cant. | Precio Unitario | Precio Item | Precio Rubro | % incidencia`.
- Las filas de **rubro** tienen solo el número.
- Los **ítems** tienen código `x.y`.
- Los **subítems** tienen la columna RUBRO vacía y el número en ITEM: el código se arma `x.y.n`.
- En los rubros **7, 17 y 18** hay subítems que cuelgan directo del rubro (código `7.n`).
- Hojas a importar:
  - `PRESUPUESTO BASE` → preciario Obra
  - `PRESUPUESTO FDO COMP.` → preciario Fondo Compensador
- Son **22 rubros** (21 es "Limpieza de obra" y 22 "Varios"). Obra tiene 56 títulos y 838 partidas; Fondo Compensador, 56 y 827.
- El encabezado ocupa dos filas, las designaciones y los precios de Obra son fórmulas, y después del cómputo hay una planilla resumen que repite los rubros.
- La columna ITEM puede tener un punto (`1.1`, `2.10`), guardado como texto.
- Particularidades actuales:
  - Fondo Compensador = Obra × 1,25, salvo el ítem `4.2.4`. (Es un dato observado, no una regla: los precios se importan, no se calculan.)
  - Fondo Compensador no tiene los ítems `10.7.16` a `10.7.26`.
  - Fondo Compensador repite el código `12.3.54` y corre los dos siguientes de 12.3 respecto de Obra. El importador lo detecta y sugiere `12.3.55` y `12.3.56`.
  - 13 partidas tienen precio 0.

## Importador

Código en `app/Importacion/`. Cada paso es independiente:

1. **`LectorPlanilla`** (archivo → filas): `.xlsx` carga solo la hoja pedida, sin estilos y sin límite de filas; en las fórmulas usa **el valor que guardó Excel, nunca recalcula** (sin valor o con `#DIV/0!`, `#REF!`, etc. queda marcada como error). `.csv` detecta `;` o `,` y UTF-8 o Windows-1252.
2. **`ParserPreciario`** (filas → rubros e ítems, sin base): ubica las columnas por título, lee `MES BASE: <MES> <AÑO>`, normaliza unidades, redondea precios a 4 decimales con `bcmath` y junta avisos con número de fila.
3. **`ComparadorPreciario`** (solo lee la base): nuevos, faltantes, cambios de precio, otros cambios, conflictos y repetidos, contra el catálogo y la versión vigente.
4. **`AplicadorImportacion`** (una transacción, todo o nada): crea la versión en borrador, los rubros e ítems nuevos y los precios, con los modelos.

### Reglas de jerarquía

| Fila | Qué es |
| --- | --- |
| RUBRO entero (`1`) | Rubro |
| RUBRO `x.y` con precio o unidad | Partida `x.y` |
| RUBRO `x.y` sin precio ni unidad | Título `x.y` |
| RUBRO `x.y` con ITEM `n` | Partida `x.y.n`; `x.y` queda como ítem actual, sin título |
| Sin RUBRO, con ITEM `n` | Partida `x.y.n` del ítem actual; si no hay (rubros 7, 17, 18), `rubro.n` |
| Sin código, unidad ni precio | Subgrupo de las partidas que siguen, hasta que cambie el ítem |
| RUBRO `COSTO`, `TOTAL`, `PLANILLA RESUMEN`, etc. | Fin del cómputo |

### Conflictos y bloqueos

- **Conflicto:** el código existe con otra designación. Si solo cambian mayúsculas, tildes, espacios o el punto final, no es conflicto sino un cambio.
- Si la designación del archivo es la de otro ítem, se sugiere ese código.
- No se aplica nada si quedan conflictos o códigos repetidos sin decisión, falta el mes base o no hay ítems.
- Los avisos (sin precio, precio 0, error de celda, etc.) **no bloquean**: revisarlos en la vista previa.
- Los ítems que no vienen en el archivo no se borran: quedan sin precio en esa versión.

### Decisiones por fila

**Por qué:** el catálogo es compartido. Resolver todo junto (por ejemplo, "actualizar catálogo" al importar Fondo Compensador) pisaría los textos que usa Obra. Por eso cada caso se decide por separado (`App\Importacion\Decisiones`):

| Caso | Opciones | Sin decidir |
| --- | --- | --- |
| Conflicto | `sugerido` (usar el código sugerido), `actualizar` (pisar el texto del catálogo), `mantener` (conservar el texto y cargar el precio ahí), `omitir` | Bloquea |
| Código repetido | Qué fila se queda con el código; cada una de las otras, `sugerido` u `omitir` | Bloquea |
| Cambio de texto o unidad (ítem o rubro) | Actualizar el catálogo sí o no | No se actualiza |

Las decisiones van por **número de fila** (los repetidos, por código). Las opciones `--aplicar-sugerencias` y `--actualizar-catalogo` del comando son un atajo que arma esas mismas decisiones.

### Carga desde el panel (solo superadmin)

1. **Preciarios** (`/admin/preciarios`): versión vigente de cada uno, historial (marcar vigente; eliminar solo borradores) y cargas sin terminar.
2. **Cargar archivo:** preciario y archivo `.xlsx` o `.csv` de hasta 10 MB.
3. **Hoja y mes base:** la hoja de `config/cotiza.php` viene preseleccionada y el mes, detectado del archivo.
4. **Vista previa** (`/admin/importaciones/{id}`): se recalcula cada vez leyendo el archivo guardado; en la base solo quedan las decisiones, que se guardan al elegirlas (se puede dejar y retomar).
5. **Confirmar** (opción "vigente", marcada por defecto) aplica en una transacción. **Descartar** borra el archivo.

Eliminar un borrador borra la versión y sus precios; **no** revierte los ítems ni los textos que esa carga agregó al catálogo.

### Registro de importaciones

Tabla `importaciones` (modelo `Importacion`): `preciario_id`, `user_id`, `archivo`, `nombre_original`, `hoja`, `mes_base`, `estado` (`pendiente`, `aplicada`, `descartada`), `decisiones` (json) y `preciario_version_id`.

- El archivo se guarda en `storage/app/private/importaciones/` con nombre aleatorio; el original queda solo como dato. Los de cargas aplicadas se conservan.
- `php artisan cotiza:limpiar-importaciones` borra archivo y registro de las pendientes y descartadas sin cambios hace más de 7 días. El scheduler lo corre una vez por día.

### Comando

```bash
# Ver qué pasaría, sin escribir nada
php artisan cotiza:importar-preciario obra ruta/obra.xlsx --vista-previa

# Importar y dejar vigente
php artisan cotiza:importar-preciario obra ruta/obra.xlsx --vigente --usuario=correo@ejemplo.com

# Fondo Compensador (después de Obra), corrigiendo la numeración
php artisan cotiza:importar-preciario fondo-compensador ruta/fondo.xlsx --aplicar-sugerencias --vigente

# CSV sin mes base en el archivo
php artisan cotiza:importar-preciario obra ruta/obra.csv --mes-base=2026-09
```

Otras opciones: `--hoja=` (por defecto, la de `config/cotiza.php`) y `--actualizar-catalogo`.

**Obra se importa primero:** define el catálogo contra el que se comparan los demás.

### Archivos originales

Los Excel reales van en `storage/app/private/preciarios-originales/`. **No se commitean** ni se copian a los tests; las pruebas usan planillas sintéticas (`tests/Support/Planillas.php`).

## Diseño

- Original, **no** el look por defecto de Breeze/Tailwind.
- Azul petróleo profundo de base, naranja terracota para botones y totales, fondo crema claro.
- Responsive desde 360 px de ancho.

### Colores (regla fija)

- La paleta vive **solo** en `tailwind.config.js` y **reemplaza** la de Tailwind: `gray-*`, `indigo-*`, `red-*`, etc. no existen.
- Nombres semánticos, escala 50 a 950: `primario`, `acento`, `fondo`, `superficie`, `texto`, `exito`, `alerta`, `peligro` (más `white`, `black`, `transparent`, `current`).
- En componentes, páginas y vistas **no puede haber** colores en hex, rgb o hsl, ni estilos inline de color.
- Cambiar la paleta tiene que ser editar solo ese archivo.
- Contraste: texto blanco sobre `acento-600` o más oscuro. `acento-500` queda para anillos de foco y detalles. Para texto secundario, `texto-500` o más oscuro.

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

- Siempre con `resources/js/lib/formato.js`: `formatPesos(valor)`, `formatNumero(valor, decimales)`, `formatCantidad(valor)`, `formatDia(fecha)`, `parseNumeroAR(texto)` y `normalizarNumero(texto)`.

### Campos de dinero y de cantidad

**Todo** importe, cantidad o porcentaje que se escribe va en `Components/CampoNumero.jsx` (hasta 4 decimales, o los que diga `decimales`) o `Components/CampoDinero.jsx` (2). No usar `<TextInput>` ni `type="number"` para números.

- `value` es el texto que se ve y `onChange` recibe el texto, no el evento. Reglas en `alEscribir()` (`lib/formato.js`).
- Los puntos de miles los pone el campo (`1.250.000,50`). **Un punto escrito es la coma decimal** (el teclado del iPhone puede no tener coma).
- Una sola coma, no más decimales de los permitidos, sin letras ni negativos; un "," inicial queda "0,".
- El cursor se queda donde estaba. Borrar sobre un punto de miles borra el dígito de al lado.
- Al pegar, `1.234,56`, `1234,56` y `1234.56` dan lo mismo. Lo que no se entiende o tiene decimales de más se ignora.
- Teclado: `inputMode="decimal"` y `enterKeyHint` ("done" salvo que se pase otro).
- **Al enviar se usa `normalizarNumero()`** (`"1250000.50"`, sin miles). Con exactamente 3 decimales agrega un cero (`12.125` → `"12.1250"`), porque `parseNumeroAR` lee `12.125` como doce mil ciento veinticinco.
- No hay runner de tests de JavaScript: `alEscribir()` se prueba a mano en el navegador.

## Accesibilidad para personas mayores

La mayoría de quienes usan Cotizá son personas mayores, muchas desde el celular. Vale para **todas las pantallas, actuales y futuras**.

- Letra base de **18 px** y **nunca menos de 16 px**; interlineado amplio.
- Botones y zonas tocables de **48 × 48 px** como mínimo, **con texto** (un ícono solo no alcanza). En celular, las acciones principales ocupan todo el ancho.
- Alto contraste: texto importante en AAA (7:1) cuando se pueda y nunca menos de AA. Nada de texto gris claro para información que importa.
- Pocos pasos y bien guiados, **una acción principal por pantalla**, lenguaje simple y directo, sin palabras técnicas.
- Confirmaciones con botones que dicen qué hacen ("Sí, quitar el ítem" / "No, volver").
- Nada que dependa de gestos escondidos (deslizar, mantener apretado) ni de pasar el mouse.
- Los errores explican qué pasó y qué hacer.
- Animaciones suaves y cortas, nada que se mueva solo; respetar `reducedMotion`.
- Sin scroll horizontal a 360 px, con letra grande y con zoom al 200 %.

### Cómo está resuelto

- **Escala de letra** (`fontSize` en `tailwind.config.js`, en rem): `xs` 16, `sm` 17, `base` 18, `lg` 20, `xl` 22, `2xl` 26, `3xl` 32, `4xl` 38, `5xl` 48, `6xl` 60.
- **"Letra más grande"** (menú del usuario y menú a pantalla completa): pone la raíz al 120 %, se guarda en `localStorage` (`cotiza-letra`) y se aplica antes de pintar (`resources/views/partials/letra.blade.php`).
- `resources/css/app.css` fija el mínimo de 48 px en botones y campos, y evita desbordes en pantallas angostas.
- Enlaces sueltos: clase `.enlace`. Botones: `PrimaryButton`, `SecondaryButton`, `DangerButton` (ancho completo en celular). Confirmaciones: `ModalConfirmacion`. Hoja desde abajo: `Modal` con `hoja`.
- Los mensajes flash salen arriba: abajo está la barra del total.

### Zonas seguras y elementos fijos (iPhone)

- Todas las vistas llevan `<html lang="es-AR">` y el viewport con `viewport-fit=cover`.
- La barra superior es `sticky`, de color sólido `primario-800` (el mismo de `theme-color`), con `padding-top: env(safe-area-inset-top)`. La barra del total lleva `env(safe-area-inset-bottom)`; los costados (notch en horizontal), la clase `.margen-seguro`; las pantallas sin barra, `.franja-superior`.
- **En elementos `sticky` o `fixed` de la página no van degradados, `backdrop-blur`, transparencias ni sombras.** Safari de iOS 26 ignora `theme-color` y toma el color de lo que está fijo arriba; con transparencias muestra el contenido borroso detrás de la hora. (El velo de los modales es la excepción.)
- Todo lo nuevo que se pegue a un borde tiene que respetar su zona segura.
- El alto de la barra superior se publica en `--alto-barra` (para `scroll-padding-top`).

### Campo de fecha

Siempre `Components/CampoFecha.jsx`: no se sale de la tarjeta en iPhone y escribe debajo la fecha en palabras (`formatDiaLargo`), porque el teléfono la muestra en su propio idioma.

### Buscador de ítems en el celular

- Los resultados **no se cierran al perder el foco** (bajar el teclado): solo al elegir un ítem, con Esc, con "Borrar lo escrito" o al tocar fuera. Nada de `onMouseDown` con `preventDefault` ni temporizadores en el `blur`.
- La tecla "Buscar" del teclado táctil solo lo baja. Con teclado de PC, Enter agrega el marcado.
- Al enfocar, el campo sube hasta debajo de la barra. Mientras hay resultados (por debajo de 1024 px) la página tiene lugar extra al final. La lista no tiene scroll propio.
- Ni el `name` ni la etiqueta del campo dicen "name" o "nombre": iPhone ofrece completar con un contacto.

### Menú a pantalla completa

`Components/MenuCompleto.jsx`, por debajo de 1024 px (celular y tablet); desde ahí, barra horizontal. Es un diálogo de Headless UI (foco encerrado, Esc, sin scroll atrás) sobre `primario-950`, y se cierra con "Cerrar" o al navegar. Un link nuevo de la barra se agrega en `AuthenticatedLayout` y aparece en los dos.

## App instalable (PWA)

Cotizá se instala en el celular o la PC y se abre como una app. **No funciona sin conexión**: sin internet solo avisa.

### Avisos sin conexión (con la app ya abierta)

Textos y lógica en `resources/js/lib/conexion.js`; lo visible, en `Components/AvisosConexion.jsx` (incluido en los dos layouts).

- **Aviso fijo** debajo de la barra mientras el navegador está sin conexión (eventos `online` y `offline`).
- **Envíos de Inertia** (todo lo que no es GET): `iniciarConexion()` envuelve `router.visit`, así que no hay que hacer nada en cada formulario. Si no hay respuesta del servidor, sale una ventana con "Probar de nuevo", que repite ese mismo envío con sus opciones. Al cerrar sesión, en cambio, explica que la sesión sigue abierta.
- **Lo escrito no se borra:** en un envío no usar `onFinish` para vaciar campos (corre también sin internet); usar `onSuccess` u `onError`. Como el envío puede repetirse, lo que se cuente por envío va en `onStart`.
- **Pedidos JSON** (ítems, búsqueda, cuentas de prueba, PDF): cada pantalla muestra el error en su lugar, con los mismos textos (`esSinRed`, `SIN_GUARDAR`).
- Si la conexión se cortó después de que el servidor recibió el envío, "Probar de nuevo" lo manda otra vez. No duplica nada: ver "Envíos repetidos".
- Para probarlo con DevTools en "Offline": el service worker sigue teniendo red, así que un cambio de pantalla puede cargar igual.

### Envíos repetidos (no duplicar)

- **Clave por envío** (`resources/js/lib/envios.js`): un interceptor de axios pone `Idempotency-Key` a todo POST, sea de Inertia o de datos; las pantallas no hacen nada. Mientras el servidor no responda (corte, 5xx o 409), el mismo envío (misma dirección y datos) **reusa la clave**: con "Probar de nuevo" o tocando otra vez el botón. Con la respuesta se descarta. Vive en memoria: recargando la página se pierde.
- No usa `crypto.randomUUID`, que no existe sin HTTPS.
- **Middleware `envio-unico`** (`EnvioUnico`): guarda 24 horas en caché el resultado, por usuario, dirección y clave, cifrado (puede llevar el enlace de invitación). Si la clave llega de nuevo no corre el controlador y responde lo mismo: la redirección con su aviso o, en los ítems, la misma `fila` y `existente` con **la ficha armada en ese momento**, no la guardada.
- Un envío con error no se guarda: corregido, vuelve a entrar. Sin clave, todo funciona como siempre.
- Si el repetido llega mientras el primero sigue en curso, espera hasta 30 s (`cotiza.envios.espera_segundos`) y después responde **409**.
- Usa el caché configurado (`database` o `file`, con bloqueos); las tablas `cache` y `cache_locks` ya existen.

| Con `envio-unico` (crean registros) |
| --- |
| Crear presupuesto y duplicarlo |
| Agregar ítem desde el buscador, ítem libre y a mano |
| Subir un archivo de preciario y confirmar la carga |
| Crear contratista |

**Un envío nuevo que cree registros lleva `->middleware('envio-unico')` en su ruta.**

Los que **solo cambian** algo no lo usan, porque repetirlos no duplica: guardar datos, cantidades y precios, ajuste, honorarios, decisiones de una carga, reabrir y desactivar o reactivar. En algunos, la segunda vez muestra un aviso aunque la primera haya salido bien: aprobar ("está aprobado"), cambiar de preciario o actualizar precios ("ya usa esos precios"), eliminar (no se encuentra) y cambiar la contraseña (la actual ya no es esa). "Reenviar invitación" manda otro correo y anula el enlace anterior.

### Qué genera cada cosa

| Archivo | Lo genera | Se commitea |
| --- | --- | --- |
| `public/iconos/*.png` y `public/favicon.ico` | `npm run iconos` (`scripts/iconos.js`, con `sharp`), a mano cuando cambia el logo o la paleta | Sí |
| `public/manifest.webmanifest` y `public/offline.html` | `npm run build` (`scripts/pwa.js`) | Sí |
| La línea `const VERSION` de `public/sw.js` | `npm run build` (el resto de `sw.js` se edita a mano) | Sí |

- Colores de `tailwind.config.js` y dibujo de `ApplicationLogo.jsx` (`scripts/logo.js` lo lee entre los comentarios `Marca` y `C o t i z á`).
- Manifest: `start_url` `/dashboard`, `scope` `/`, `standalone`. Las etiquetas del `<head>` están en `resources/views/partials/pwa.blade.php` (layout y páginas de error).
- Al cambiar la paleta: `npm run iconos` y después `npm run build`.

### Service worker (`public/sw.js`, sin librerías)

**No guarda datos de presupuestos ni de usuarios.**

| Guarda | Nunca guarda |
| --- | --- |
| `/build/assets/` con hash, `/iconos/`, el manifest, `offline.html` y las fuentes de fonts.bunny.net | Páginas HTML, respuestas de Inertia, JSON, PDF, Excel, nada de las rutas de la app y nada que no sea GET |

- Una navegación sin conexión muestra `offline.html`. Como Inertia pide datos y no páginas, `resources/js/lib/pwa.js` abre la dirección de verdad cuando un pedido GET falla por la red.
- La versión es un hash de lo que puede guardar. Al activarse una nueva borra las cachés anteriores y toma el control (`skipWaiting`, `clients.claim`).
- Se registra en producción y en `localhost`.

### Celulares compartidos

- `NoGuardarEnCache` pone `Cache-Control: no-store` y `Pragma: no-cache` en todas las respuestas de la app (con sesión o sin ella).
- El historial de Inertia va **cifrado** y se borra al cerrar sesión, al llegar al login y al cortar la sesión de un desactivado: "atrás" no muestra pantallas anteriores. El navegador solo cifra con HTTPS o en `localhost`; entrando por la IP de la PC no se cifra.
- Si el navegador restaura la página desde su memoria, se recarga.

### Aviso "Instalar Cotizá"

- Tarjeta en el inicio (`Components/TarjetaInstalar.jsx`) y opción en el menú del usuario (`ModalInstalar.jsx`). El estado está en `lib/instalar.js`.
- Chrome, Edge y Samsung Internet: botón que abre la instalación (`beforeinstallprompt`).
- **iPhone y iPad** (`PasosIPhone.jsx`): 1. Tocar Compartir. 2. "Agregar a inicio". 3. "Agregar".
- "Ahora no" oculta la tarjeta 30 días (`localStorage`, `cotiza-instalar-despues`). Abierta como app, no se muestra nada.

## Cuentas

### Ingreso y contraseñas

- **"Recordarme"** (sin marcar por defecto): cookie de 400 días, `HttpOnly` y, en producción, `Secure`. **Sin marcarla, cerrar el navegador cierra la sesión** (`SESSION_EXPIRE_ON_CLOSE`, por defecto `true`); algunos celulares restauran igual la sesión al reabrir, y ahí vence a las 2 horas.
- Cerrar sesión cambia el `remember_token`: anula "Recordarme" **en todos los dispositivos** de esa cuenta.
- **Cambiar la contraseña desde el perfil cierra los otros dispositivos:** cambia el `remember_token`, `Auth::logoutOtherDevices` renueva la cookie de "Recordarme" de este y `App\Support\Sesiones` borra las otras filas de `sessions`. La sesión actual sigue abierta.
- **Restablecerla** ("Olvidé mi contraseña" o invitación) cierra **todas** las sesiones de la cuenta.
- El middleware `AuthenticateSession` (`bootstrap/app.php`) corta cualquier sesión abierta con una contraseña anterior, también si se cambió por consola.
- **Sesión vencida con la pantalla abierta** (`resources/js/lib/sesion.js`): ante un 419 se pide un token nuevo (`/sanctum/csrf-cookie`) y se repite el pedido; con "Recordarme" sigue solo, sin él va al ingreso.
- **Olvido de contraseña:** con `COTIZA_CORREO_ACTIVO=false` (por defecto) no hay recuperación por correo. Un contratista la recupera con el superadmin: **Contratistas → la cuenta → Reenviar invitación**, y se le pasa el enlace. El superadmin no tiene cómo desde la app (hace falta la consola del servidor).
- Los campos de contraseña usan siempre `Components/CampoContrasena.jsx` (botón para verla; al enviar vuelve a ocultarse).
- Ningún campo puede tener letra menor a 16 px (iOS hace zoom). La escala del proyecto ya lo cumple; no usar `maximum-scale` ni `user-scalable=no`.

- **Nadie puede eliminar su propia cuenta**: `DELETE /profile` responde 403. Las bajas las hace el superadmin.

### Gestión de contratistas (`/admin/contratistas`, solo superadmin)

- Listado con búsqueda (nombre, empresa, correo), filtro por estado y paginación; alta, edición, reenvío de invitación, desactivar y reactivar.
- `empresa` es "Nombre de la empresa" y, con `color_pdf`, solo la cambia el superadmin.
- Datos en `users`: `empresa`, `telefono`, `notas_internas` (**solo las ve el superadmin**; ocultas en la serialización) y `ultimo_acceso_at` (lo completa un listener del evento `Login`).
- El rol creado desde el panel es siempre `contratista`. Las rutas solo resuelven contratistas: con el id del superadmin dan 404.
- **No se borran contratistas: las bajas son por desactivación**, así se conservan sus presupuestos.
- Al desactivar se borran sus sesiones (driver `database`), se anula "Recordarme" y los enlaces pendientes; además `CerrarSesionSiInactivo` corta cualquier sesión que quede.

### Invitación por correo

- No se carga contraseña: se genera una aleatoria y se manda `InvitacionContratista` con el enlace "Elegir mi contraseña" (`/invitacion/{token}`).
- Usa el restablecimiento de contraseña de Laravel con un *broker* propio (`invitaciones` en `config/auth.php`, tabla `invitacion_tokens`): dura **72 horas** y sirve una vez. El "olvidé mi contraseña" sigue en 60 minutos.
- Reenviar genera un enlace nuevo y anula el anterior. Cambiar el correo también anula los pendientes.
- **Enlace de respaldo:** después de crear o reenviar, el panel permite copiar el mismo enlace, por si el correo no llega (o falla el envío).
- En local, `MAIL_MAILER=log`: el correo queda escrito en `storage/logs/laravel.log`.

## Deploy

Subdominio en hosting compartido de Hostinger. **Los pasos, comando por comando, están en `deploy/LEEME.md`.**

### Servidor

- Alias SSH `cotiza-hosting` (puerto 65002, clave ed25519), sin sudo.
- PHP CLI 8.4 en `/opt/alt/php84/usr/bin/php`, Composer 2, git. **No hay Node**: los assets se compilan en la PC.
- MySQL: base y usuario `u309866061_cotiza`. **La contraseña vive solo en el `.env` del servidor**, nunca en el repo.
- **Por ahora no hay correo ni cron:**
  - `MAIL_MAILER=log`. En producción ese correo **no se registra** (llevaría el enlace para elegir contraseña) y el panel pide pasar el enlace con "Copiar enlace de acceso". "¿Olvidaste tu contraseña?" está oculto y sus rutas dan 404.
  - No se configura `schedule:run`. Las importaciones viejas se limpian a mano con `php artisan cotiza:limpiar-importaciones`.
  - Para activar el correo: completar `MAIL_*`, poner `COTIZA_CORREO_ACTIVO=true` en el `.env` y correr `php artisan config:cache`.
- **Sin queue workers**: nada puede depender de procesos en segundo plano.
- **`proc_open` está desactivado en el PHP del hosting.** Nada puede lanzar programas desde PHP (`proc_open`, `exec`, `Process`):
  - El deploy corre `composer install --no-scripts` y después `artisan package:discover`. Un script nuevo en `composer.json` que haga falta en producción hay que agregarlo a `instalar_dependencias` de `deploy/actualizar.sh`.
  - El enlace `public/storage` lo crea el script con `ln`, no `artisan storage:link`.
  - No sirven `schedule:run` (un cron tiene que llamar al comando directo), `MAIL_MAILER=sendmail` ni `artisan about`.

### Estructura en `~/cotiza/` (fuera de la carpeta pública)

`releases/<AAAAMMDD-HHMMSS>-<commit>/`, `current` (enlace a la activa), `shared/.env`, `shared/storage/`, `backups/`, `paquetes/`. La carpeta del subdominio es un enlace a `current/public` (o, si no se puede, un `.htaccess` que reescribe a un enlace `_app`); lo detectado queda en `shared/deploy.conf`.

### Scripts

| Archivo | Qué hace |
| --- | --- |
| `deploy/empaquetar.ps1` (PC) | Exige el repo limpio, compila, verifica que los archivos generados no cambien y arma `deploy/salida/cotiza-<commit>.tar.gz` (commit + `public/build`, sin `vendor`) |
| `deploy/actualizar.sh` (servidor) | `--primera-vez`, `--publicar`, `--ensayo` y la actualización |

- La actualización: composer, backup de la base (se guardan 5), migraciones, cachés, cambio atómico de `current` y verificaciones 9a a 9f. Si algo falla vuelve a la versión anterior y, si hubo migraciones, restaura el backup: **"SE VOLVIÓ ATRÁS"**. Se conservan 3 versiones.
- Con migraciones pendientes el sitio queda **en mantenimiento** hasta pasar las verificaciones, para que restaurar el backup no borre nada que alguien haya cargado en el medio.
- Los archivos nuevos que tengan que persistir van en `storage/` (es lo único compartido entre versiones, junto con el `.env`).
- Cambiar el `.env` del servidor exige `php artisan config:cache`.

### La app en producción

- `APP_ENV=production` fuerza `https` en los enlaces; del proxy se cree solo `X-Forwarded-Proto` (no la IP). `public/.htaccess` redirige a HTTPS.
- `LOG_STACK=daily`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, `QUEUE_CONNECTION=sync`.
- **La instalación como app (PWA) necesita HTTPS.** `sw.js` y el manifest se sirven con `Cache-Control: no-cache` (lo verifica el paso 9b).
- PHP de la web: 8.3 o superior, subidas de 10 MB o más. PDF y Excel piden 512M de memoria; alcanza con 256M.
- **DomPDF** necesita `dom`, `mbstring` y `gd`, y escribe en `storage/fonts/`.

## Forma de trabajo

- Por fases chicas.
- **Migraciones:** se crean siempre con `php artisan make:migration`, con la fecha real; **nunca con fecha inventada**. Una fecha futura haría que las siguientes corran antes en una instalación desde cero.
- **La IA no commitea**: deja el cambio listo y propone el título del commit.
- Cada fase lleva sus tests Pest.
- Antes de cerrar: `php artisan test`, `vendor/bin/pint` y `npm run build`.

## Puesta en marcha local

1. `composer install` y `npm install` (PHP necesita las extensiones `bcmath`, `zip` y `gd`)
2. Copiar `.env.example` a `.env`, crear la base MySQL `cotiza` y correr `php artisan key:generate`
3. Completar `SUPERADMIN_NAME`, `SUPERADMIN_EMAIL` y `SUPERADMIN_PASSWORD`
4. `php artisan migrate --seed`
5. `php artisan serve` y `npm run dev`

## Mapa del código

- Roles: `app/Enums/Rol.php`, `app/Models/User.php`
- Middleware: `VerificarRol` (alias `rol`, uso `rol:superadmin`), `CerrarSesionSiInactivo`, `EnvioUnico` (alias `envio-unico`) y `SoloModo` (alias `solo-modo`)
- Login: `app/Http/Requests/Auth/LoginRequest.php`
- Superadmin: `database/seeders/SuperadminSeeder.php` + `config/cotiza.php`
- Importador: `app/Importacion/` y `app/Console/Commands/ImportarPreciario.php`
- Presupuestos: `app/Presupuestos/`, `PresupuestoController`, `PresupuestoItemController`, `PresupuestoPreciarioController`, `PresupuestoAjusteController`, `PresupuestoAprobacionController`, `PresupuestoPolicy` y `resources/js/Pages/Presupuestos/` (el editor en `Editor/`)
- Contratistas: `ContratistaController`, `app/Support/Invitaciones.php`, `app/Notifications/`, `app/Listeners/` y `resources/js/Pages/Admin/Contratistas/`
- Panel de preciarios: `app/Http/Controllers/Admin/` y `resources/js/Pages/Admin/{Preciarios,Importaciones}/`
- Deploy: `deploy/`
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
| 4 | Importador | Hecha |
| 5 | Pantalla de carga con vista previa | Hecha |
| 6 | Carga inicial real desde esa pantalla (la hace el dueño) | Hecha |
| 7 | Contratistas | Hecha |
| 8 | Presupuestos | Hecha |
| 9 | Editor de ítems | Hecha |
| 10 | Switch de preciario | Hecha |
| 11 | Celular y personas mayores, con Terminar presupuesto | Hecha |
| 12 | Vista previa, ajuste del total y aprobación | Hecha |
| 13 | PDF, compartir y Excel | Hecha |
| 14 | PWA: app instalable | Hecha |
| 15 | Deploy | Scripts listos: se da por hecha cuando la primera instalación funcione |
| 16a | Arreglos de iPhone (notch, fecha, buscador) y menú a pantalla completa | Hecha, falta probarla en un iPhone |
| 16b | Plazo de obra, dirección, empresa del contratista y color del PDF | Hecha |
| 16c | Honorarios del representante técnico y datos del emisor fijos al aprobar | Hecha |
| 16d | Avisos sin conexión, cierre de otras sesiones al cambiar la contraseña y totales juntos en el Excel | Hecha |
| 16e | Evitar duplicados al reintentar sin conexión | Hecha |
| 16f | Modo de presupuesto cargado a mano | Hecha |
| 16g | Precio por unidad en el modo a mano y campos de dinero con miles | Hecha |
