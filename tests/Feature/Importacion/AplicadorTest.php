<?php

use App\Enums\EstadoVersion;
use App\Importacion\AplicadorImportacion;
use App\Importacion\ComparadorPreciario;
use App\Importacion\LectorPlanilla;
use App\Importacion\OpcionesImportacion;
use App\Importacion\ParserPreciario;
use App\Importacion\ResultadoImportacion;
use App\Importacion\ResultadoParseo;
use App\Models\Item;
use App\Models\ItemPrecio;
use App\Models\Preciario;
use App\Models\PreciarioVersion;
use App\Models\Rubro;
use App\Models\User;
use Database\Seeders\PreciarioSeeder;
use Tests\Support\Planillas;

beforeEach(function () {
    $this->seed(PreciarioSeeder::class);
    $this->obra = Preciario::where('slug', 'obra')->firstOrFail();
});

afterEach(fn () => Planillas::borrarTemporales());

function parseoDe(array $datos): ResultadoParseo
{
    return (new ParserPreciario)->parsear((new LectorPlanilla)->leer(Planillas::csv(Planillas::filas($datos))));
}

function importar(Preciario $preciario, array $datos, mixed ...$opciones): ResultadoImportacion
{
    return app(AplicadorImportacion::class)->aplicar(parseoDe($datos), $preciario, new OpcionesImportacion(...$opciones));
}

const ARTEFACTOS = [
    ['12', null, 'SANITARIA'],
    ['12.3', null, 'Artefactos'],
    [null, '53', 'Lavatorio', 'u', '10'],
    [null, '54', 'Depósito de inodoro', 'u', '20'],
    [null, '55', 'Piletón', 'u', '30'],
    [null, '56', 'Colocación de artefactos', 'u', '40'],
];

// Como el Excel real de Fondo Compensador: repite el 54 y corre los siguientes.
const CORRIDOS = [
    ['12', null, 'SANITARIA'],
    ['12.3', null, 'Artefactos'],
    [null, '53', 'Lavatorio', 'u', '12'],
    [null, '54', 'Depósito de inodoro', 'u', '25'],
    [null, '54', 'Piletón', 'u', '37'],
    [null, '55', 'Colocación de artefactos', 'u', '50'],
];

test('crea una versión en borrador con el catálogo y los precios', function () {
    $usuario = User::factory()->superadmin()->create();

    $resultado = importar($this->obra, Planillas::basico(), nombreArchivo: 'obra.csv', usuarioId: $usuario->id);
    $version = $resultado->version->refresh();

    expect($resultado->aplicada())->toBeTrue()
        ->and($version->estado)->toBe(EstadoVersion::Borrador)
        ->and($version->mes_base->toDateString())->toBe('2026-09-01')
        ->and($version->nombre_archivo)->toBe('obra.csv')
        ->and($version->cargada_por)->toBe($usuario->id)
        ->and(Rubro::count())->toBe(2)
        ->and(Item::count())->toBe(7)
        ->and($version->precios()->count())->toBe(6)
        ->and(Item::ordenados()->first()->clave_orden)->toBe('0001.0001');
});

test('con vigente archiva la versión anterior', function () {
    $primera = importar($this->obra, Planillas::basico(), vigente: true)->version;
    $segunda = importar($this->obra, Planillas::basico(), vigente: true)->version;

    expect($primera->refresh()->estado)->toBe(EstadoVersion::Archivada)
        ->and($segunda->refresh()->estado)->toBe(EstadoVersion::Vigente)
        ->and(Item::count())->toBe(7);
});

test('informa los precios que cambian sin marcar diferencias de redondeo', function () {
    importar($this->obra, ARTEFACTOS, vigente: true);
    $nuevos = ARTEFACTOS;
    $nuevos[2][4] = '10,00001';
    $nuevos[3][4] = '25';

    $comparacion = app(ComparadorPreciario::class)->comparar(parseoDe($nuevos), $this->obra);

    expect($comparacion->cambiosPrecio)->toBe([
        ['codigo' => '12.3.54', 'anterior' => '20.0000', 'nuevo' => '25.0000', 'porcentaje' => '25.00'],
    ]);
});

test('no borra del catálogo los ítems que no vienen: quedan sin precio', function () {
    importar($this->obra, ARTEFACTOS, vigente: true);

    $resultado = importar($this->obra, array_slice(ARTEFACTOS, 0, 4), vigente: true);

    expect(array_column($resultado->comparacion->faltantes, 'codigo'))->toBe(['12.3.55', '12.3.56'])
        ->and(Item::count())->toBe(5)
        ->and($this->obra->precioVigente(Item::firstWhere('codigo', '12.3.56')))->toBeNull();
});

test('con códigos repetidos o conflictos no aplica nada', function () {
    importar($this->obra, ARTEFACTOS);
    $fondo = Preciario::where('slug', 'fondo-compensador')->firstOrFail();

    $resultado = importar($fondo, CORRIDOS, vigente: true);

    expect($resultado->aplicada())->toBeFalse()
        ->and($resultado->comparacion->repetidos)->toBe(['12.3.54' => [9, 10]])
        ->and(array_column($resultado->comparacion->conflictos, 'sugerido'))->toBe(['12.3.55', '12.3.56'])
        ->and($resultado->bloqueos)->toHaveCount(3)
        ->and(PreciarioVersion::count())->toBe(1)
        ->and(ItemPrecio::count())->toBe(4);
});

test('con las sugerencias aplica los códigos corregidos', function () {
    importar($this->obra, ARTEFACTOS);
    $fondo = Preciario::where('slug', 'fondo-compensador')->firstOrFail();

    $resultado = importar($fondo, CORRIDOS, vigente: true, aplicarSugerencias: true);

    expect($resultado->aplicada())->toBeTrue()
        ->and(Item::count())->toBe(5)
        ->and($fondo->precioVigente(Item::firstWhere('codigo', '12.3.54')))->toBe('25.0000')
        ->and($fondo->precioVigente(Item::firstWhere('codigo', '12.3.55')))->toBe('37.0000')
        ->and($fondo->precioVigente(Item::firstWhere('codigo', '12.3.56')))->toBe('50.0000');
});

test('un conflicto sin sugerencia solo se acepta actualizando el catálogo', function () {
    importar($this->obra, ARTEFACTOS);
    $nuevos = ARTEFACTOS;
    $nuevos[2][2] = 'Lavatorio con pedestal';

    expect(importar($this->obra, $nuevos, aplicarSugerencias: true)->aplicada())->toBeFalse()
        ->and(importar($this->obra, $nuevos, actualizarCatalogo: true)->aplicada())->toBeTrue()
        ->and(Item::firstWhere('codigo', '12.3.53')->designacion)->toBe('Lavatorio con pedestal');
});

test('actualiza designaciones y unidades solo con la opción', function () {
    importar($this->obra, ARTEFACTOS);
    $nuevos = ARTEFACTOS;
    $nuevos[2][2] = 'LAVATORIO.';
    $nuevos[2][3] = 'gl';

    $sinOpcion = importar($this->obra, $nuevos);
    $item = Item::firstWhere('codigo', '12.3.53');

    expect($sinOpcion->aplicada())->toBeTrue()
        ->and(array_column($sinOpcion->comparacion->cambios, 'campo'))->toBe(['designacion', 'unidad'])
        ->and([$item->designacion, $item->unidad])->toBe(['Lavatorio', 'u']);

    importar($this->obra, $nuevos, actualizarCatalogo: true);

    expect([$item->refresh()->designacion, $item->unidad])->toBe(['LAVATORIO.', 'gl']);
});

test('sin mes base no aplica, salvo que se indique', function () {
    $parseo = (new ParserPreciario)->parsear((new LectorPlanilla)->leer(Planillas::csv(Planillas::filas(Planillas::basico(), null))));
    $aplicador = app(AplicadorImportacion::class);

    expect($aplicador->aplicar($parseo, $this->obra, new OpcionesImportacion)->aplicada())->toBeFalse()
        ->and($aplicador->aplicar($parseo, $this->obra, new OpcionesImportacion(mesBase: '2026-08-01'))->version->mes_base->toDateString())->toBe('2026-08-01');
});
