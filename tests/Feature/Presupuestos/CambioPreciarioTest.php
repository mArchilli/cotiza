<?php

use App\Enums\ModoPrecio;
use App\Models\Item;
use App\Models\ItemPrecio;
use App\Models\Preciario;
use App\Models\PreciarioVersion;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use App\Models\User;
use App\Presupuestos\CalculadoraPresupuesto;
use Database\Seeders\PreciarioSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->seed(PreciarioSeeder::class);
    [$this->obra, $this->fondo] = [preciario('obra'), preciario('fondo-compensador')];
    $this->vObra = versionDe($this->obra);
    $this->vFondo = versionDe($this->fondo);
    $this->usuario = User::factory()->create();
    $this->presupuesto = Presupuesto::factory()->create(['user_id' => $this->usuario->id, 'preciario_version_id' => $this->vObra->id]);
    $this->actingAs($this->usuario);
});

function preciario(string $slug): Preciario
{
    return Preciario::where('slug', $slug)->firstOrFail();
}

function versionDe(Preciario $preciario, string $mes = '2026-09-01'): PreciarioVersion
{
    $version = PreciarioVersion::factory()->create(['preciario_id' => $preciario->id, 'mes_base' => $mes]);
    $version->marcarVigente();

    return $version;
}

function ponerPrecio(Item $item, PreciarioVersion $version, string $precio): void
{
    ItemPrecio::factory()->create(['item_id' => $item->id, 'preciario_version_id' => $version->id, 'precio_unitario' => $precio]);
}

/**
 * Fila del presupuesto, con precio en Obra y en Fondo (null: no está en ese preciario).
 */
function fila(?string $obra, ?string $fondo, array $datos = []): PresupuestoItem
{
    $item = Item::factory()->create();

    if ($obra !== null) {
        ponerPrecio($item, test()->vObra, $obra);
    }
    if ($fondo !== null) {
        ponerPrecio($item, test()->vFondo, $fondo);
    }

    return PresupuestoItem::factory()->create($datos + [
        'presupuesto_id' => test()->presupuesto->id,
        'item_id' => $item->id,
        'codigo' => $item->codigo,
        'cantidad' => '2',
        'precio_unitario_preciario' => $obra,
    ]);
}

function recalcular(): void
{
    app(CalculadoraPresupuesto::class)->recalcular(test()->presupuesto);
}

function vistaPrevia(Preciario $destino)
{
    return test()->getJson(route('presupuestos.preciario.vista-previa', [test()->presupuesto, 'preciario_id' => $destino->id]));
}

function cambiarA(Preciario $destino, ?int $version = null)
{
    return test()->post(route('presupuestos.preciario.aplicar', test()->presupuesto), [
        'preciario_id' => $destino->id,
        'version_id' => $version ?? $destino->versionVigente()->value('id'),
    ]);
}

function totales(): array
{
    $p = test()->presupuesto->refresh();

    return [$p->subtotal, $p->total];
}

test('cambia de Obra a Fondo Compensador y vuelve, con el precio de cada versión', function () {
    $fila = fila('100', '125');
    recalcular();

    cambiarA($this->fondo)->assertRedirect()->assertSessionHas('exito');

    expect($fila->refresh()->precio_unitario_preciario)->toBe('125.0000')
        ->and($fila->modo_precio)->toBe(ModoPrecio::Preciario)
        ->and($this->presupuesto->refresh()->preciario_version_id)->toBe($this->vFondo->id)
        ->and($this->presupuesto->preciario_id)->toBe($this->fondo->id)
        ->and(totales())->toBe(['250.00', '250.00']);

    cambiarA($this->obra)->assertRedirect();

    expect($fila->refresh()->precio_unitario_preciario)->toBe('100.0000')
        ->and(totales())->toBe(['200.00', '200.00']);
});

test('sin precio o con precio 0 en el destino, queda el anterior como propio y para revisar', function (?string $precioFondo) {
    $fila = fila('1000.5', $precioFondo);
    recalcular();

    cambiarA($this->fondo)->assertSessionHas('exito', fn (string $m) => str_contains($m, '1 ítem para revisar'));

    expect($fila->refresh()->modo_precio)->toBe(ModoPrecio::UnitarioManual)
        ->and($fila->precio_unitario_manual)->toBe('1000.5000')
        ->and($fila->precio_unitario_preciario)->toBe($precioFondo === null ? null : '0.0000')
        ->and($fila->revisar_precio)->toBeTrue()
        ->and(totales())->toBe(['2001.00', '2001.00']);
})->with(['sin precio' => [null], 'precio 0' => ['0']]);

test('el aviso se apaga al editar el precio, no al cambiar la cantidad', function () {
    $fila = fila('100', null);
    cambiarA($this->fondo);
    $editar = fn (array $datos) => $this->patchJson(
        route('presupuestos.items.update', [$this->presupuesto, $fila]),
        $datos + ['modo_precio' => 'unitario_manual', 'cantidad' => '2', 'precio_unitario_manual' => '100'],
    )->assertOk();

    $editar(['cantidad' => '5']);
    expect($fila->refresh()->revisar_precio)->toBeTrue();

    $editar(['precio_unitario_manual' => '150']);
    expect($fila->refresh()->revisar_precio)->toBeFalse();
});

test('el aviso se apaga al volver al precio del preciario', function () {
    $fila = fila('100', '0');
    cambiarA($this->fondo);

    $this->patchJson(route('presupuestos.items.update', [$this->presupuesto, $fila]), ['modo_precio' => 'preciario', 'cantidad' => '2'])
        ->assertOk();

    expect($fila->refresh()->revisar_precio)->toBeFalse();
});

test('el precio propio y el final directo no cambian, pero sí su referencia', function () {
    $propio = fila('100', '125', ['modo_precio' => ModoPrecio::UnitarioManual, 'precio_unitario_manual' => '80']);
    $directo = fila('100', null, ['modo_precio' => ModoPrecio::TotalManual, 'total_manual' => '999.99']);
    recalcular();

    cambiarA($this->fondo);

    expect($propio->refresh()->precio_unitario_manual)->toBe('80.0000')
        ->and($propio->precio_unitario_preciario)->toBe('125.0000')
        ->and($propio->revisar_precio)->toBeFalse()
        ->and($directo->refresh()->total_manual)->toBe('999.99')
        ->and($directo->precio_unitario_preciario)->toBeNull()
        ->and($directo->modo_precio)->toBe(ModoPrecio::TotalManual)
        ->and($directo->revisar_precio)->toBeFalse()
        ->and(totales())->toBe(['1159.99', '1159.99']);
});

test('los ítems libres no cambian y el ajuste se mantiene', function (string $tipo, string $valor, string $total) {
    $this->presupuesto->forceFill(['ajuste_tipo' => $tipo, 'ajuste_valor' => $valor])->save();
    $libre = PresupuestoItem::factory()->create([
        'presupuesto_id' => $this->presupuesto->id,
        'modo_precio' => ModoPrecio::UnitarioManual,
        'precio_unitario_preciario' => null,
        'precio_unitario_manual' => '50',
    ]);
    fila('100', '125');
    recalcular();
    $antes = $libre->refresh()->only('precio_unitario_manual', 'precio_unitario_preciario', 'importe_base', 'modo_precio');

    cambiarA($this->fondo);

    expect($libre->refresh()->only(array_keys($antes)))->toBe($antes)
        ->and($this->presupuesto->refresh()->ajuste_tipo->value)->toBe($tipo)
        ->and($this->presupuesto->ajuste_valor)->toBe(bcadd($valor, '0', 4))
        ->and(totales())->toBe(['300.00', $total]);
})->with([
    'porcentaje' => ['porcentaje', '10', '330.00'],
    'monto' => ['monto', '-40', '260.00'],
]);

test('la vista previa muestra los cambios y no escribe nada', function () {
    $cambia = fila('100', '125');
    fila('200', null);
    fila('10', '12.5', ['modo_precio' => ModoPrecio::UnitarioManual, 'precio_unitario_manual' => '10']);
    recalcular();
    $foto = fn () => [
        Presupuesto::find($this->presupuesto->id)->getAttributes(),
        PresupuestoItem::orderBy('id')->get()->map->getAttributes()->all(),
    ];
    $antes = $foto();

    $vista = vistaPrevia($this->fondo)->assertOk()->json();

    expect($foto())->toBe($antes)
        ->and($vista['actual']['preciario'])->toBe($this->obra->nombre)
        ->and($vista['destino'])->toMatchArray(['versionId' => $this->vFondo->id, 'mesBase' => '2026-09-01'])
        ->and($vista['antes']['total'])->toBe('620.00')
        ->and($vista['despues']['total'])->toBe('670.00')
        ->and($vista['diferencia'])->toBe(['pesos' => '50.00', 'porcentaje' => '8.06'])
        ->and($vista['cuenta'])->toBe(['cambian' => 1, 'precioPropio' => 1, 'sinCambios' => 1])
        ->and(collect($vista['items'])->firstWhere('id', $cambia->id))
        ->toMatchArray(['estado' => 'cambia', 'anterior' => '100.0000', 'nuevo' => '125.0000']);
});

test('actualiza a una versión vigente más nueva del mismo preciario, con aviso solo si hace falta', function () {
    $this->withoutVite();
    $fila = fila('100', '125');
    $ficha = fn () => $this->get(route('presupuestos.show', $this->presupuesto))->assertOk();

    $ficha()->assertInertia(fn (AssertableInertia $p) => $p->where('preciosNuevos', null));

    $nueva = versionDe($this->obra, '2026-10-01');
    ponerPrecio($fila->item, $nueva, '110');

    $ficha()->assertInertia(fn (AssertableInertia $p) => $p
        ->where('preciosNuevos.mesBase', '2026-10-01')
        ->where('preciosNuevos.anteriores', false)
        ->where('presupuesto.mesBase', '2026-09-01'));

    cambiarA($this->obra)->assertSessionHas('exito', 'Actualizamos los precios al mes base octubre 2026.');

    expect($fila->refresh()->precio_unitario_preciario)->toBe('110.0000')
        ->and($this->presupuesto->refresh()->preciario_version_id)->toBe($nueva->id)
        ->and(totales())->toBe(['220.00', '220.00']);
    $ficha()->assertInertia(fn (AssertableInertia $p) => $p->where('preciosNuevos', null));
});

test('da un error claro sin versión vigente destino o si ya usa esos precios', function () {
    vistaPrevia($this->obra)->assertStatus(422)->assertJsonPath('errors.preciario_id.0', 'El presupuesto ya usa esos precios.');

    $this->vFondo->forceFill(['estado' => 'archivada'])->save();

    vistaPrevia($this->fondo)->assertStatus(422)
        ->assertJsonPath('errors.preciario_id.0', "{$this->fondo->nombre} no tiene una versión vigente.");
    cambiarA($this->fondo, $this->vFondo->id)->assertSessionHasErrors('preciario_id');

    expect($this->presupuesto->refresh()->preciario_version_id)->toBe($this->vObra->id);
});

test('no aplica si la vigente cambió después de la vista previa', function () {
    versionDe($this->fondo, '2026-10-01');

    cambiarA($this->fondo, $this->vFondo->id)->assertSessionHasErrors('preciario_id');

    expect($this->presupuesto->refresh()->preciario_version_id)->toBe($this->vObra->id);
});

test('otro usuario recibe 403, también el superadmin', function (string $rol) {
    $this->actingAs($rol === 'superadmin' ? User::factory()->superadmin()->create() : User::factory()->create());

    vistaPrevia($this->fondo)->assertForbidden();
    cambiarA($this->fondo)->assertForbidden();
})->with(['contratista', 'superadmin']);
