<?php

use App\Enums\TipoItem;
use App\Importacion\ErrorCelda;
use App\Importacion\ErrorImportacion;
use App\Importacion\LectorPlanilla;
use App\Importacion\ParserPreciario;
use App\Importacion\TipoAviso;
use Tests\Support\Planillas;

afterEach(fn () => Planillas::borrarTemporales());

function leerYParsear(string $archivo, ?string $hoja = 'PRESUPUESTO BASE')
{
    return (new ParserPreciario)->parsear((new LectorPlanilla)->leer($archivo, $hoja));
}

test('lee un xlsx con la jerarquía completa', function () {
    $resultado = leerYParsear(Planillas::xlsx(Planillas::filas(Planillas::basico())));

    expect($resultado->mesBase)->toBe('2026-09-01')
        ->and($resultado->rubros)->toHaveCount(2)
        ->and($resultado->itemsDeTipo(TipoItem::Partida))->toHaveCount(6)
        ->and($resultado->items[0]->precio)->toBe('100.5000');
});

test('usa el valor guardado de las fórmulas y marca las que fallan', function () {
    $resultado = leerYParsear(Planillas::xlsx(Planillas::filas([
        ['1', null, 'RUBRO'],
        // El valor guardado no coincide con la cuenta: no se tiene que recalcular.
        ['1.1', null, ['=DATOS!A1', 'Designación guardada'], 'm2', ['=1+1', 5567.274952200001]],
        ['1.2', null, 'Dividido cero', 'm2', ['=1/0', '#DIV/0!']],
        ['1.3', null, 'Referencia rota', 'm2', ['=DATOS!A1', '#REF!']],
        ['1.4', null, 'Sin valor guardado', 'm2', '=2+2'],
    ])));

    expect($resultado->items[0]->precio)->toBe('5567.2750')
        ->and($resultado->items[0]->designacion)->toBe('Designación guardada')
        ->and(array_column($resultado->items, 'precio'))->toBe(['5567.2750', null, null, null])
        ->and(array_map(fn ($a) => $a->mensaje, $resultado->avisosDeTipo(TipoAviso::ErrorCelda)))->toBe([
            '1.2: precio con #DIV/0!.',
            '1.3: precio con #REF!.',
            '1.4: precio con fórmula sin valor guardado.',
        ]);
});

test('no corta las filas en 1000', function () {
    $datos = [['1', null, 'RUBRO'], ['1.1', null, 'Título']];

    foreach (range(1, 1500) as $n) {
        $datos[] = [null, (string) $n, "Partida {$n}", 'u', $n];
    }

    expect(leerYParsear(Planillas::xlsx(Planillas::filas($datos)))->items)->toHaveCount(1501);
});

test('si la hoja no existe lista las que hay', function () {
    (new LectorPlanilla)->leer(Planillas::xlsx(Planillas::filas([])), 'OTRA');
})->throws(ErrorImportacion::class, 'Hojas disponibles: "PRESUPUESTO BASE", "DATOS"');

test('lee un csv con ; en Windows-1252 y números argentinos', function () {
    $resultado = leerYParsear(Planillas::csv(Planillas::filas([
        ['1', null, 'ALBAÑILERÍA'],
        ['1.1', null, 'Cañería Ø 0,100', 'm²', '5.567,27'],
        ['1.2', null, 'Redondo', 'n°', '5.567'],
        ['1.3', null, 'Con punto', 'día', '5567.27'],
        ['1.4', null, 'Con error', 'u', '#REF!'],
    ]), ';', 'Windows-1252'), null);

    expect($resultado->rubros[1]->nombre)->toBe('ALBAÑILERÍA')
        ->and($resultado->items[0]->designacion)->toBe('Cañería Ø 0,100')
        ->and(array_column($resultado->items, 'precio'))->toBe(['5567.2700', '5567.0000', '5567.2700', null])
        ->and($resultado->unidades())->toBe(['m2', 'nº', 'dia', 'u']);
});

test('lee un csv con , y punto decimal', function () {
    $resultado = leerYParsear(Planillas::csv(Planillas::filas([
        ['1', null, 'RUBRO'],
        ['1.10', null, 'Con coma, en el texto', 'm2', '5567.27'],
        ['1.2', null, 'Tres decimales', 'm2', '5.567'],
    ]), ','), null);

    expect($resultado->items[0]->codigo)->toBe('1.10')
        ->and($resultado->items[0]->designacion)->toBe('Con coma, en el texto')
        ->and(array_column($resultado->items, 'precio'))->toBe(['5567.2700', '5.5670']);
});

test('una celda con error queda marcada', function () {
    $planilla = (new LectorPlanilla)->leer(Planillas::csv([['#DIV/0!']]));

    expect($planilla->filas[1][0])->toBeInstanceOf(ErrorCelda::class);
});
