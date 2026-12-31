<?php

use App\Enums\ModoPrecio;
use App\Models\Item;
use App\Models\ItemPrecio;
use App\Models\Preciario;
use App\Models\PreciarioVersion;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use App\Models\Rubro;
use App\Models\User;
use Database\Seeders\PreciarioSeeder;

beforeEach(function () {
    $this->seed(PreciarioSeeder::class);
    $version = fn (string $slug) => PreciarioVersion::factory()->vigente()->create([
        'preciario_id' => Preciario::where('slug', $slug)->value('id'),
    ]);
    [$this->obra, $this->fondo] = [$version('obra'), $version('fondo-compensador')];
    $this->usuario = User::factory()->create();
    $this->rubro = Rubro::factory()->create(['numero' => 12, 'nombre' => 'SANITARIA']);
    $this->presupuesto = Presupuesto::factory()->create(['user_id' => $this->usuario->id, 'preciario_version_id' => $this->obra->id]);
    $this->actingAs($this->usuario);
});

/** Partida del catálogo con precio en Obra y, x 1,25, en Fondo. */
function partida(string $codigo, string $designacion, ?string $precio = '100', array $datos = []): Item
{
    $item = Item::factory()->create($datos + ['rubro_id' => test()->rubro->id, 'codigo' => $codigo, 'designacion' => $designacion, 'unidad' => 'u']);

    if ($precio !== null) {
        ItemPrecio::factory()->create(['item_id' => $item->id, 'preciario_version_id' => test()->obra->id, 'precio_unitario' => $precio]);
        ItemPrecio::factory()->create(['item_id' => $item->id, 'preciario_version_id' => test()->fondo->id, 'precio_unitario' => bcmul($precio, '1.25', 4)]);
    }

    return $item;
}

function buscar(string $q, ?Presupuesto $presupuesto = null): array
{
    return test()->getJson(route('presupuestos.catalogo', [$presupuesto ?? test()->presupuesto, 'q' => $q]))
        ->assertOk()->json('resultados');
}

function codigos(string $q): array
{
    return array_column(buscar($q), 'codigo');
}

function agregarItem(Item $item)
{
    return test()->postJson(route('presupuestos.items.store', test()->presupuesto), ['item_id' => $item->id]);
}

function editar(PresupuestoItem $fila, array $datos)
{
    return test()->patchJson(route('presupuestos.items.update', [test()->presupuesto, $fila]), $datos + ['modo_precio' => $fila->modo_precio->value]);
}

test('busca por el comienzo del código, con el exacto primero', function () {
    partida('12.30', 'Treinta');
    partida('12.3.2', 'Dos');
    partida('12.3', 'Exacto');
    partida('2.12', 'Otro');

    expect(codigos('12.3'))->toBe(['12.3', '12.3.2', '12.30'])
        ->and(codigos('12.3.'))->toBe(['12.3.2']);
});

test('busca palabras en cualquier orden, sin tildes ni mayúsculas, solo partidas', function () {
    partida('1.1', 'Depósito de INODORO termoplástico');
    partida('1.2', 'Inodoro pedestal');
    partida('1.3', 'Depósito de inodoro', datos: ['tipo' => 'titulo']);

    expect(codigos('inodoro deposito'))->toBe(['1.1'])
        ->and(codigos('TERMOPLASTICO'))->toBe(['1.1'])
        ->and(codigos('inodoro'))->toBe(['1.1', '1.2'])
        ->and(codigos('bidet'))->toBe([])
        ->and(codigos('i'))->toBe([]);
});

test('devuelve como máximo 15 resultados en orden de código', function () {
    foreach (range(20, 1) as $n) {
        partida("3.{$n}", 'Caño de prueba');
    }

    expect(codigos('cano'))->toBe(array_map(fn (int $n) => "3.{$n}", range(1, 15)));
});

test('el precio es el de la versión de ese presupuesto y marca lo agregado', function () {
    $item = partida('1.1', 'Lavatorio', '80');
    partida('1.2', 'Sin precio', null);
    $deFondo = Presupuesto::factory()->create(['user_id' => $this->usuario->id, 'preciario_version_id' => $this->fondo->id]);
    agregarItem($item)->assertOk();

    [$lavatorio, $sinPrecio] = buscar('1.');
    expect($lavatorio)->toMatchArray(['precio' => '80.0000', 'agregado' => true, 'unidad' => 'u', 'rubro' => '12 · SANITARIA'])
        ->and($sinPrecio['precio'])->toBeNull()
        ->and(buscar('1.1', $deFondo)[0])->toMatchArray(['precio' => '100.0000', 'agregado' => false]);
});

test('otro usuario recibe 403 en todos los endpoints del editor', function () {
    $item = partida('1.1', 'Lavatorio');
    agregarItem($item);
    $fila = PresupuestoItem::sole();
    $this->actingAs(User::factory()->superadmin()->create());

    $this->getJson(route('presupuestos.catalogo', [$this->presupuesto, 'q' => 'lav']))->assertForbidden();
    agregarItem($item)->assertForbidden();
    $this->postJson(route('presupuestos.items.libre', $this->presupuesto), ['designacion' => 'x', 'modo_precio' => 'total_manual', 'total_manual' => '1'])->assertForbidden();
    editar($fila, ['cantidad' => '9'])->assertForbidden();
    $this->deleteJson(route('presupuestos.items.destroy', [$this->presupuesto, $fila]))->assertForbidden();

    expect($fila->refresh()->cantidad)->toBeNull();
});

test('no se alcanza una fila de otro presupuesto', function () {
    $ajena = PresupuestoItem::factory()->create();

    editar($ajena, ['cantidad' => '9'])->assertNotFound();
    $this->deleteJson(route('presupuestos.items.destroy', [$this->presupuesto, $ajena]))->assertNotFound();
});

test('agregar copia los datos y el precio, y no duplica', function () {
    $item = partida('1.1', 'Lavatorio', '80');

    agregarItem($item)->assertOk()->assertJson(['existente' => false, 'rubros' => [['nombre' => 'SANITARIA']]]);
    $fila = PresupuestoItem::sole();
    agregarItem($item)->assertOk()->assertJson(['existente' => true, 'fila' => $fila->id]);

    expect($fila->only('codigo', 'designacion', 'unidad', 'rubro_id'))->toBe([
        'codigo' => '1.1', 'designacion' => 'Lavatorio', 'unidad' => 'u', 'rubro_id' => $this->rubro->id,
    ])
        ->and($fila->modo_precio)->toBe(ModoPrecio::Preciario)
        ->and($fila->precio_unitario_preciario)->toBe('80.0000')
        ->and(PresupuestoItem::count())->toBe(1);
});

test('sin precio o con precio 0 entra con precio unitario propio', function (?string $precio, ?string $copiado) {
    agregarItem(partida('1.1', 'Grupo electrógeno', $precio))->assertOk();
    $fila = PresupuestoItem::sole();

    expect($fila->modo_precio)->toBe(ModoPrecio::UnitarioManual)
        ->and($fila->precio_unitario_preciario)->toBe($copiado);
})->with([['0', '0.0000'], [null, null]]);

test('sin precio en el preciario no se puede pasar a modo preciario', function () {
    agregarItem(partida('1.1', 'Sin precio', null));

    editar(PresupuestoItem::sole(), ['modo_precio' => 'preciario'])->assertJsonValidationErrors('modo_precio');
});

test('no se agregan títulos', function () {
    agregarItem(partida('1.1', 'Título', null, ['tipo' => 'titulo']))->assertJsonValidationErrors('item_id');
});

test('cambiar cantidad y modos recalcula importes y totales', function () {
    agregarItem(partida('1.1', 'Lavatorio', '80'));
    $fila = PresupuestoItem::sole();

    editar($fila, ['cantidad' => '1.234,5'])->assertOk()->assertJson([
        'totales' => ['subtotal' => '98760.00', 'total' => '98760.00'],
        'rubros' => [['subtotal' => '98760.00', 'items' => [['cantidad' => '1234.5000', 'importe' => '98760.00']]]],
    ]);

    editar($fila, ['modo_precio' => 'unitario_manual', 'cantidad' => '2', 'precio_unitario_manual' => '10,5555'])
        ->assertJson(['totales' => ['total' => '21.11']]);

    // Precio final directo: no hace falta la cantidad.
    editar($fila, ['modo_precio' => 'total_manual', 'cantidad' => '', 'total_manual' => '5.000,25'])
        ->assertJson(['totales' => ['total' => '5000.25']]);

    editar($fila, ['modo_precio' => 'preciario', 'cantidad' => '3'])->assertJson(['totales' => ['total' => '240.00']]);

    expect($this->presupuesto->refresh()->total)->toBe('240.00');
});

test('agrega un ítem libre, lo ubica al final de su rubro y lo quita', function () {
    agregarItem(partida('1.2', 'Segunda'));
    $libre = fn (array $datos) => $this->postJson(route('presupuestos.items.libre', $this->presupuesto), $datos);

    $libre(['designacion' => 'Flete', 'unidad' => 'M²', 'rubro_id' => $this->rubro->id, 'cantidad' => '2', 'modo_precio' => 'unitario_manual', 'precio_unitario_manual' => '50'])->assertOk();
    $libre(['designacion' => 'Limpieza', 'modo_precio' => 'total_manual', 'total_manual' => '300'])->assertOk();
    $respuesta = agregarItem(partida('1.1', 'Primera'))->assertOk();

    expect($respuesta->json('rubros.0.items.*.designacion'))->toBe(['Primera', 'Segunda', 'Flete'])
        ->and($respuesta->json('rubros.1.nombre'))->toBe('Otros')
        ->and($respuesta->json('totales.total'))->toBe('400.00');

    $flete = PresupuestoItem::where('designacion', 'Flete')->sole();
    expect($flete->item_id)->toBeNull()->and($flete->codigo)->toBeNull()->and($flete->unidad)->toBe('m2');

    $this->deleteJson(route('presupuestos.items.destroy', [$this->presupuesto, $flete]))
        ->assertOk()
        ->assertJson(['totales' => ['total' => '300.00']]);
});

test('un ítem libre exige designación y precio, y no usa el modo preciario', function (array $datos, string $campo) {
    $this->postJson(route('presupuestos.items.libre', $this->presupuesto), $datos + ['designacion' => 'x', 'modo_precio' => 'unitario_manual', 'precio_unitario_manual' => '1'])
        ->assertJsonValidationErrors($campo);
})->with([
    [['designacion' => ''], 'designacion'],
    [['precio_unitario_manual' => ''], 'precio_unitario_manual'],
    [['modo_precio' => 'total_manual'], 'total_manual'],
    [['modo_precio' => 'preciario'], 'modo_precio'],
]);

test('valida los números con mensajes en español', function (string $campo, string $valor, string $mensaje) {
    agregarItem(partida('1.1', 'Lavatorio'));
    $fila = PresupuestoItem::sole();

    editar($fila, [$campo => $valor])->assertJsonValidationErrors([$campo => $mensaje]);

    expect($fila->refresh()->{$campo})->toBeNull();
})->with([
    ['cantidad', '-1', 'no puede ser negativo'],
    ['cantidad', 'doce', 'número válido'],
    ['cantidad', '1,23456', 'hasta 4 decimales'],
    ['cantidad', '1.000.000.000', 'demasiado grande'],
    ['precio_unitario_manual', '-0,01', 'no puede ser negativo'],
    ['total_manual', '10,555', 'hasta 2 decimales'],
]);

test('rechaza un importe que no entraría en la base', function () {
    agregarItem(partida('1.1', 'Lavatorio'));

    editar(PresupuestoItem::sole(), ['modo_precio' => 'unitario_manual', 'cantidad' => '999999999', 'precio_unitario_manual' => '999999999999'])
        ->assertJsonValidationErrors('cantidad');

    expect(PresupuestoItem::sole()->cantidad)->toBeNull();
});

test('la búsqueda tiene límite de pedidos por minuto', function () {
    foreach (range(1, 90) as $n) {
        buscar('x');
    }

    $this->getJson(route('presupuestos.catalogo', [$this->presupuesto, 'q' => 'x']))->assertTooManyRequests();
});
