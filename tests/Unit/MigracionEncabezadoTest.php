<?php

use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// Fuera de Feature a propósito: sin la transacción de RefreshDatabase, como al migrar de verdad.
uses(TestCase::class, DatabaseMigrations::class);

test('la migración del encabezado conserva las filas, completa la fecha y quita columnas', function () {
    $migracion = require database_path('migrations/2026_12_31_003100_cambiar_encabezado_de_presupuestos.php');
    $item = PresupuestoItem::factory()->create();

    // Vuelve al esquema anterior y deja una fila como las de antes.
    $migracion->down();
    DB::table('presupuestos')->update([
        'nombre' => 'EP 12', 'cliente' => 'Municipio', 'fecha' => null, 'created_at' => '2026-05-03 10:00:00',
    ]);

    $migracion->up();

    $presupuesto = Presupuesto::sole();

    expect($presupuesto->escuela)->toBe('EP 12')
        ->and($presupuesto->localidad)->toBe('')
        ->and($presupuesto->fecha->toDateString())->toBe('2026-05-03')
        // Cambiar la tabla no se lleva los ítems por delante.
        ->and($presupuesto->items()->pluck('id')->all())->toBe([$item->id])
        ->and(Schema::hasColumns('presupuestos', ['escuela', 'localidad', 'fecha']))->toBeTrue();

    foreach (['nombre', 'cliente', 'distrito', 'establecimiento', 'tipo_obra', 'fecha_computo', 'notas'] as $columna) {
        expect(Schema::hasColumn('presupuestos', $columna))->toBeFalse();
    }
});
