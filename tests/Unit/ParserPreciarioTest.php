<?php

use App\Enums\TipoItem;
use App\Importacion\Decimal;
use App\Importacion\ErrorCelda;
use App\Importacion\ErrorImportacion;
use App\Importacion\ParserPreciario;
use App\Importacion\Planilla;
use App\Importacion\ResultadoParseo;
use App\Importacion\TipoAviso;
use Tests\Support\Planillas;

function parsear(array $datos, ?string $mesBase = 'MES BASE: SEPTIEMBRE 2026'): ResultadoParseo
{
    $filas = [];

    foreach (Planillas::filas($datos, $mesBase) as $i => $celdas) {
        $filas[$i + 1] = array_filter($celdas, fn ($celda) => $celda !== null);
    }

    return (new ParserPreciario)->parsear(new Planilla(array_filter($filas)));
}

function porCodigo(ResultadoParseo $resultado): array
{
    return array_column($resultado->items, null, 'codigo');
}

test('detecta el encabezado en dos filas y el mes base', function (string $texto, ?string $esperado) {
    $resultado = parsear(Planillas::basico(), $texto);

    expect($resultado->mesBase)->toBe($esperado)
        ->and($resultado->items)->not->toBeEmpty();
})->with([
    ['MES BASE: SEPTIEMBRE 2026', '2026-09-01'],
    ['Mes base: Setiembre de 2026', '2026-09-01'],
    ['MES BASE: MARZO 2027', '2027-03-01'],
    ['sin fecha', null],
]);

test('ubica las columnas por título, no por posición', function () {
    $resultado = (new ParserPreciario)->parsear(new Planilla([
        1 => ['Precio Unitario', 'Unid.', 'DESIGNACION', 'ITEM', 'RUBRO'],
        2 => [4 => '1', 2 => 'RUBRO UNO'],
        3 => [4 => '1.1', 2 => 'Algo', 1 => 'm2', 0 => '10'],
    ]));

    expect($resultado->items[0]->precio)->toBe('10.0000')
        ->and($resultado->items[0]->unidad)->toBe('m2');
});

test('sin encabezados avisa con un error', function () {
    (new ParserPreciario)->parsear(new Planilla([1 => ['cualquier cosa']]));
})->throws(ErrorImportacion::class);

test('arma la jerarquía de rubros, títulos, partidas y subgrupos', function () {
    $resultado = parsear(Planillas::basico());
    $items = porCodigo($resultado);

    expect(array_keys($resultado->rubros))->toBe([1, 7])
        ->and(array_keys($items))->toBe(['1.1', '1.2', '1.2.1', '1.4.1', '1.4.2', '7.1', '7.2'])
        ->and($items['1.1']->tipo)->toBe(TipoItem::Partida)
        ->and($items['1.2']->tipo)->toBe(TipoItem::Titulo)
        ->and($items['1.2']->precio)->toBeNull()
        ->and($items['1.4.1']->designacion)->toBe('Cerco de obra')
        ->and($items['7.1']->subgrupo)->toBeNull()
        ->and($items['7.2']->subgrupo)->toBe('GRIFERIAS')
        ->and($items['7.2']->unidad)->toBe('nº')
        ->and($items['1.1']->fila)->toBe(7)
        ->and($resultado->avisos)->toBe([]);
});

test('el subgrupo termina cuando cambia el ítem y un ITEM con punto se respeta', function () {
    $items = porCodigo(parsear([
        ['13', null, 'GAS'],
        ['13.5', null, 'ARTEFACTOS'],
        [null, null, 'Equipamiento de cocina'],
        [null, '2.1', 'Horno chico', 'nº', 1],
        [null, '2.10', 'Horno grande', 'n°', 2],
        ['13.6', null, 'VARIOS'],
        [null, 1, 'Rejilla', 'u', 3],
    ]));

    expect($items['13.5.2.1']->subgrupo)->toBe('Equipamiento de cocina')
        ->and($items['13.5.2.10']->designacion)->toBe('Horno grande')
        ->and($items['13.6.1']->subgrupo)->toBeNull();
});

test('redondea los precios a 4 decimales con strings', function (string|float|int $entrada, string $esperado) {
    expect(Decimal::redondear(Decimal::desde($entrada)))->toBe($esperado);
})->with([
    [5567.274952200001, '5567.2750'],
    [100081.24738054385, '100081.2474'],
    [1.00005, '1.0001'],
    ['2.00004999', '2.0000'],
    ['5.567,27', '5567.2700'],
    ['5567.27', '5567.2700'],
    ['$ 1.234.567,5', '1234567.5000'],
    ['1,234,567.89', '1234567.8900'],
    ['5.567', '5567.0000'],
    [5.567, '5.5670'],
    [3, '3.0000'],
    [1.0E-7, '0.0000'],
]);

test('avisa precios en 0, faltantes, errores, unidades raras y filas sueltas', function () {
    $resultado = parsear([
        ['1', null, 'RUBRO'],
        ['1.1', null, 'Gratis', 'u', 0],
        ['1.2', null, 'Sin precio', 'u'],
        ['1.3', null, 'Con error', 'u', new ErrorCelda('#DIV/0!')],
        ['1.4', null, 'Texto', 'u', 'consultar'],
        ['1.5', null, 'Unidad rara', 'bolsa', 1],
        [null, null, 'Suelta', 'm2', 5],
        ['xx', null, 'Basura'],
        [null, null, null, null, 0],
    ]);
    $filas = fn (TipoAviso $tipo) => array_map(fn ($aviso) => $aviso->filas[0], $resultado->avisosDeTipo($tipo));

    expect($filas(TipoAviso::PrecioCero))->toBe([7])
        ->and($filas(TipoAviso::SinPrecio))->toBe([8])
        ->and($filas(TipoAviso::ErrorCelda))->toBe([9, 10])
        ->and($filas(TipoAviso::UnidadDesconocida))->toBe([11])
        ->and($filas(TipoAviso::NoInterpretada))->toBe([12, 13])
        ->and(porCodigo($resultado)['1.1']->precio)->toBe('0.0000')
        ->and(porCodigo($resultado)['1.3']->precio)->toBeNull();
});

test('avisa los códigos repetidos con todas sus filas', function () {
    $resultado = parsear([
        ['12', null, 'SANITARIA'],
        ['12.3', null, 'Artefactos'],
        [null, '54', 'Uno', 'u', 1],
        [null, '54', 'Otro', 'u', 2],
    ]);

    expect($resultado->avisosDeTipo(TipoAviso::CodigoRepetido)[0]->filas)->toBe([8, 9])
        ->and($resultado->items)->toHaveCount(3);
});
