<?php

use App\Enums\ModoPrecio;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use App\Models\User;
use App\Presupuestos\DocumentoPresupuesto;

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->create());
    $this->post(route('presupuestos.store'), ['modo' => 'manual', 'escuela' => 'EP 7', 'localidad' => 'Azul', 'fecha' => '2026-10-01']);
    $this->presupuesto = Presupuesto::sole();
});

function agregarManual(array $datos = [])
{
    return test()->postJson(route('presupuestos.items.manual', test()->presupuesto), $datos + [
        'designacion' => 'Pintura', 'unidad' => 'm2', 'cantidad' => '3',
        'modo_precio' => 'unitario_manual', 'precio_unitario_manual' => '33.33',
    ]);
}

function cambiarManual(array $datos)
{
    return test()->patchJson(route('presupuestos.items.manual.update', [test()->presupuesto, PresupuestoItem::sole()]), $datos);
}

function cuenta(string $modo, string $cantidad, string $precio)
{
    return test()->getJson(route('presupuestos.items.manual.cuenta', [
        test()->presupuesto, 'modo_precio' => $modo, 'cantidad' => $cantidad, 'precio' => $precio,
    ]));
}

test('con precio por unidad, el total es cantidad x unitario redondeado', function (string $cantidad, string $unitario, string $total) {
    agregarManual(['cantidad' => $cantidad, 'precio_unitario_manual' => $unitario])
        ->assertOk()
        ->assertJsonPath('totales.total', $total)
        ->assertJsonPath('rubros.0.items.0.modo', 'unitario_manual')
        ->assertJsonPath('rubros.0.items.0.importeBase', $total);

    expect(PresupuestoItem::sole())->modo_precio->toBe(ModoPrecio::UnitarioManual)->total_manual->toBeNull();
})->with([
    'exacto' => ['3', '33.33', '99.99'],
    'la mitad hacia arriba' => ['1.5', '0.33', '0.50'],
    'con miles' => ['2', '1.250.000,50', '2500001.00'],
]);

test('los números normalizados se guardan como son', function () {
    agregarManual(['cantidad' => '1500', 'precio_unitario_manual' => '1250000.50'])->assertOk();

    expect(PresupuestoItem::sole())->cantidad->toBe('1500.0000')->precio_unitario_manual->toBe('1250000.5000');
});

// Sin el cero de más, "12.125" se lee como doce mil ciento veinticinco (ver normalizarNumero en formato.js).
test('una cantidad de tres decimales llega completada a cuatro', function () {
    agregarManual(['cantidad' => '12.1250'])->assertOk();

    expect(PresupuestoItem::sole()->cantidad)->toBe('12.1250');
});

test('pasa de un precio al otro conservando el total', function (string $cantidad, string $total) {
    agregarManual(['cantidad' => $cantidad, 'modo_precio' => 'total_manual', 'total_manual' => $total])->assertOk();

    cambiarManual(['modo_precio' => 'unitario_manual'])->assertOk()->assertJsonPath('totales.total', $total);
    expect(PresupuestoItem::sole())->modo_precio->toBe(ModoPrecio::UnitarioManual)->total_manual->toBeNull();

    // Repetirlo (sin conexión, "Probar de nuevo") no cambia nada.
    cambiarManual(['modo_precio' => 'unitario_manual'])->assertOk()->assertJsonPath('totales.total', $total);

    cambiarManual(['modo_precio' => 'total_manual'])->assertOk()->assertJsonPath('totales.total', $total);
    expect(PresupuestoItem::sole())->total_manual->toBe($total)->precio_unitario_manual->toBeNull();
})->with([
    'no divide justo' => ['3', '100.00'],
    'cantidad con decimales' => ['120.5', '850000.00'],
    'cantidad grande' => ['70000', '1000000.00'],
    'un centavo entre muchos' => ['9999.9999', '0.01'],
]);

test('el precio por unidad de una conversión se ve redondeado en el documento', function () {
    agregarManual(['modo_precio' => 'total_manual', 'total_manual' => '100']);
    cambiarManual(['modo_precio' => 'unitario_manual'])->assertJsonPath('rubros.0.items.0.precioManual', '33.3333333333');

    $item = app(DocumentoPresupuesto::class)->armar($this->presupuesto->fresh())['items'][0];

    expect($item['importe'])->toBe('100.00')->and($item['precioUnitario'])->toStartWith('33.333');
});

test('cambiar la cantidad respeta lo que se escribió', function () {
    agregarManual();
    cambiarManual(['cantidad' => '10'])->assertJsonPath('totales.total', '333.30');
    cambiarManual(['modo_precio' => 'total_manual'])->assertJsonPath('totales.total', '333.30');
    cambiarManual(['cantidad' => '5'])->assertJsonPath('totales.total', '333.30')->assertJsonPath('rubros.0.items.0.precioUnidad', '66.66');
});

test('al cambiar puede venir el precio nuevo', function () {
    agregarManual();
    cambiarManual(['modo_precio' => 'total_manual', 'total_manual' => '500'])->assertJsonPath('totales.total', '500.00');
});

test('valida el precio por unidad con mensajes en español', function (array $cambios, string $campo, string $mensaje) {
    agregarManual($cambios)->assertStatus(422)->assertJsonPath("errors.{$campo}.0", $mensaje);

    expect(PresupuestoItem::count())->toBe(0);
})->with([
    'vacío' => [['precio_unitario_manual' => ''], 'precio_unitario_manual', 'Falta el precio por unidad.'],
    'negativo' => [['precio_unitario_manual' => '-1'], 'precio_unitario_manual', 'El campo precio por unidad no puede ser negativo.'],
    'letras' => [['precio_unitario_manual' => 'mucho'], 'precio_unitario_manual', 'Escribí un número válido en precio por unidad, por ejemplo 1.234,56.'],
    'falta el total' => [['modo_precio' => 'total_manual'], 'total_manual', 'Falta el precio total del ítem.'],
    'forma rara' => [['modo_precio' => 'preciario'], 'modo_precio', 'Elegí si es precio por unidad o precio total del ítem.'],
]);

test('la cuenta en vivo la hace la calculadora y no guarda nada', function () {
    cuenta('unitario_manual', '1.5', '0.33')->assertOk()->assertJson(['total' => '0.50']);
    cuenta('total_manual', '3', '100')->assertOk()->assertJson(['total' => '100.00', 'porUnidad' => '33.33']);
    cuenta('total_manual', '0', '100')->assertOk()->assertJson(['porUnidad' => null]);
    cuenta('unitario_manual', 'x', '1')->assertStatus(422);

    expect(PresupuestoItem::count())->toBe(0);

    $this->actingAs(User::factory()->create());
    cuenta('total_manual', '1', '1')->assertForbidden();
});
