<?php

use App\Models\Item;
use App\Models\ItemPrecio;
use App\Models\Preciario;
use Database\Seeders\PreciarioSeeder;
use Illuminate\Database\UniqueConstraintViolationException;

test('clave_orden ordena los códigos de forma natural', function () {
    foreach (['10.1', '1.10', '2.1', '1.2', '1.9'] as $codigo) {
        Item::factory()->create(['codigo' => $codigo]);
    }

    expect(Item::ordenados()->pluck('codigo')->all())->toBe(['1.2', '1.9', '1.10', '2.1', '10.1']);
});

test('clave_orden se recalcula al cambiar el código', function () {
    $item = Item::factory()->create(['codigo' => '1.4.3']);
    expect($item->clave_orden)->toBe('0001.0004.0003');

    $item->update(['codigo' => '7.2']);
    expect($item->refresh()->clave_orden)->toBe('0007.0002');
});

test('la unidad se normaliza al guardar y un título no la lleva', function () {
    expect(Item::factory()->create(['unidad' => ' M² '])->unidad)->toBe('m2')
        ->and(Item::factory()->titulo()->create(['unidad' => 'm2'])->unidad)->toBeNull();
});

test('un precio con 4 decimales no pierde precisión', function () {
    $precio = ItemPrecio::factory()->create(['precio_unitario' => '12345678.9012']);

    expect($precio->refresh()->precio_unitario)->toBe('12345678.9012');
});

test('no se pueden repetir códigos de ítem', function () {
    Item::factory()->create(['codigo' => '12.3.54']);

    Item::factory()->create(['codigo' => '12.3.54']);
})->throws(UniqueConstraintViolationException::class);

test('no se puede repetir el precio de un ítem en la misma versión', function () {
    $precio = ItemPrecio::factory()->create();

    ItemPrecio::factory()->create($precio->only('preciario_version_id', 'item_id'));
})->throws(UniqueConstraintViolationException::class);

test('el PreciarioSeeder no duplica preciarios', function () {
    $this->seed(PreciarioSeeder::class);
    $this->seed(PreciarioSeeder::class);

    expect(Preciario::orderBy('orden')->pluck('slug')->all())->toBe(['obra', 'fondo-compensador']);
});
