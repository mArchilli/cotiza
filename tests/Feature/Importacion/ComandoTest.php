<?php

use App\Enums\EstadoVersion;
use App\Models\Item;
use App\Models\ItemPrecio;
use App\Models\PreciarioVersion;
use App\Models\Rubro;
use App\Models\User;
use Database\Seeders\PreciarioSeeder;
use Tests\Support\Planillas;

beforeEach(fn () => $this->seed(PreciarioSeeder::class));

afterEach(fn () => Planillas::borrarTemporales());

test('la vista previa muestra el resumen y no escribe nada', function () {
    $archivo = Planillas::xlsx(Planillas::filas(Planillas::basico()));

    $this->artisan('cotiza:importar-preciario', ['preciario' => 'obra', 'archivo' => $archivo, '--vista-previa' => true, '--vigente' => true])
        ->expectsOutputToContain('Partidas:')
        ->expectsOutputToContain('no se escribió nada')
        ->assertSuccessful();

    expect([Rubro::count(), Item::count(), PreciarioVersion::count(), ItemPrecio::count()])->toBe([0, 0, 0, 0]);
});

test('importa con la hoja configurada, el usuario y el mes base indicados', function () {
    $usuario = User::factory()->superadmin()->create(['email' => 'duenio@example.com']);
    $archivo = Planillas::xlsx(Planillas::filas(Planillas::basico()), 'PRESUPUESTO FDO COMP.');

    $this->artisan('cotiza:importar-preciario', [
        'preciario' => 'fondo-compensador',
        'archivo' => $archivo,
        '--vigente' => true,
        '--mes-base' => '2026-10',
        '--usuario' => 'duenio@example.com',
    ])->assertSuccessful();

    $version = PreciarioVersion::sole();

    expect($version->estado)->toBe(EstadoVersion::Vigente)
        ->and($version->mes_base->toDateString())->toBe('2026-10-01')
        ->and($version->cargada_por)->toBe($usuario->id)
        ->and($version->nombre_archivo)->toBe(basename($archivo));
});

test('falla con un mensaje en español', function (array $argumentos, string $mensaje) {
    $archivo = Planillas::xlsx(Planillas::filas(Planillas::basico()));

    $this->artisan('cotiza:importar-preciario', $argumentos + ['preciario' => 'obra', 'archivo' => $archivo])
        ->expectsOutputToContain($mensaje)
        ->assertFailed();

    expect(PreciarioVersion::count())->toBe(0);
})->with([
    'preciario' => [['preciario' => 'otro'], 'No existe ese preciario'],
    'hoja' => [['--hoja' => 'NADA'], 'Hojas disponibles'],
    'mes' => [['--mes-base' => '09-2026'], 'AAAA-MM'],
    'usuario' => [['--usuario' => 'nadie@example.com'], 'No hay ningún usuario'],
    'archivo' => [['archivo' => 'no-esta.xlsx'], 'No existe el archivo'],
]);
