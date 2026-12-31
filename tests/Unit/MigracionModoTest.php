<?php

use App\Enums\ModoPresupuesto;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

// Fuera de Feature a propósito: sin la transacción de RefreshDatabase, como al migrar de verdad.
uses(TestCase::class, DatabaseMigrations::class);

test('los presupuestos existentes quedan con preciario y no pierden sus ítems', function () {
    $migracion = require database_path('migrations/2026_12_31_163753_add_modo_to_presupuestos_table.php');
    $item = PresupuestoItem::factory()->create();
    $presupuesto = $item->presupuesto;

    $migracion->down();
    $migracion->up();

    expect($presupuesto->fresh())
        ->modo->toBe(ModoPresupuesto::Preciario)
        ->preciario_id->toBe($presupuesto->preciario_id)
        ->preciario_version_id->toBe($presupuesto->preciario_version_id)
        ->and($item->fresh())->not->toBeNull();
});

test('con presupuestos a mano no se vuelve atrás', function () {
    $migracion = require database_path('migrations/2026_12_31_163753_add_modo_to_presupuestos_table.php');
    Presupuesto::factory()->create()->forceFill(['modo' => 'manual', 'preciario_id' => null, 'preciario_version_id' => null])->save();

    expect(fn () => $migracion->down())->toThrow(RuntimeException::class);
    expect(Presupuesto::count())->toBe(1);

    // Al terminar, la base de prueba se desarma volviendo atrás todo.
    Presupuesto::query()->forceDelete();
});

test('con precios por unidad de más de 4 decimales no se achica la columna', function () {
    $migracion = require database_path('migrations/2026_12_31_170941_ampliar_decimales_de_precio_unitario_manual.php');
    PresupuestoItem::factory()->create(['precio_unitario_manual' => '33.3333333333']);

    expect(fn () => $migracion->down())->toThrow(RuntimeException::class);

    // Al terminar, la base de prueba se desarma volviendo atrás todo.
    PresupuestoItem::query()->delete();
});
