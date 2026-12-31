<?php

use App\Models\Presupuesto;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Fuera de Feature a propósito: sin la transacción de RefreshDatabase, como al migrar de verdad.
uses(TestCase::class, DatabaseMigrations::class);

test('los presupuestos existentes quedan con el total de obra igual al total', function () {
    $migracion = require database_path('migrations/2026_12_31_140606_add_honorarios_to_presupuestos_table.php');
    $presupuesto = Presupuesto::factory()->create();

    $migracion->down();
    DB::table('presupuestos')->update(['total' => '1234.56']);
    $migracion->up();

    expect($presupuesto->fresh())
        ->total_obra->toBe('1234.56')
        ->total->toBe('1234.56')
        ->honorarios_importe->toBe('0.00')
        ->honorarios_tipo->toBeNull();
});

test('los ya aprobados quedan con los datos actuales del usuario y los borradores sin nada', function () {
    $migracion = require database_path('migrations/2026_12_31_140607_add_emisor_to_presupuestos_table.php');
    $usuario = User::factory()->create(['name' => 'Ana', 'empresa' => 'Obras Sur']);
    $usuario->forceFill(['color_pdf' => '#8F3D28'])->save();
    [$aprobado, $eliminado, $borrador] = Presupuesto::factory()->count(3)->create(['user_id' => $usuario->id])->all();

    $migracion->down();
    DB::table('presupuestos')->whereIn('id', [$aprobado->id, $eliminado->id])->update(['estado' => 'aprobado']);
    DB::table('presupuestos')->where('id', $eliminado->id)->update(['deleted_at' => now()]);
    $migracion->up();

    $emisor = fn (Presupuesto $p) => array_values((array) DB::table('presupuestos')->where('id', $p->id)
        ->first(['emisor_empresa', 'emisor_nombre', 'emisor_color']));

    expect($emisor($aprobado))->toBe(['Obras Sur', 'Ana', '#8F3D28'])
        ->and($emisor($eliminado))->toBe(['Obras Sur', 'Ana', '#8F3D28'])
        ->and($emisor($borrador))->toBe([null, null, null]);
});
