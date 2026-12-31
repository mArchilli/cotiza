<?php

use App\Enums\ModoPrecio;
use App\Enums\TipoAjuste;
use App\Presupuestos\CalculadoraPresupuesto;
use App\Presupuestos\ErrorCalculo;
use App\Presupuestos\LineaCalculo;
use App\Presupuestos\ResultadoCalculo;

function calcular(array $lineas, ?TipoAjuste $tipo = null, ?string $valor = null): ResultadoCalculo
{
    return (new CalculadoraPresupuesto)->calcular($lineas, $tipo, $valor);
}

/** Una línea por cada importe, con cantidad 1. */
function lineasDe(string ...$importes): array
{
    return array_map(fn (string $importe) => new LineaCalculo(cantidad: '1', unitarioPreciario: $importe), $importes);
}

test('usa el precio según el modo de cada ítem', function () {
    $resultado = calcular([
        'preciario' => new LineaCalculo(cantidad: '2', unitarioPreciario: '150.5000', unitarioManual: '999'),
        'manual' => new LineaCalculo(ModoPrecio::UnitarioManual, '2', '150.5000', '200.0000'),
        'total' => new LineaCalculo(ModoPrecio::TotalManual, '7', '150.5000', '200.0000', '1234.56'),
        'sin precio' => new LineaCalculo(cantidad: '5'),
        'sin cantidad' => new LineaCalculo(unitarioPreciario: '10'),
    ]);

    expect($resultado->importesBase)->toBe([
        'preciario' => '301.00', 'manual' => '400.00', 'total' => '1234.56', 'sin precio' => '0.00', 'sin cantidad' => '0.00',
    ])
        ->and($resultado->subtotal)->toBe('1935.56')
        ->and($resultado->total)->toBe('1935.56')
        ->and($resultado->importesFinales)->toBe($resultado->importesBase);
});

test('redondea a 2 decimales los precios de 4, con la mitad hacia arriba', function (string $cantidad, string $unitario, string $esperado) {
    expect(calcular([new LineaCalculo(cantidad: $cantidad, unitarioPreciario: $unitario)])->subtotal)->toBe($esperado);
})->with([
    ['3', '0.3333', '1.00'],
    ['1.5', '100.0050', '150.01'],
    ['1', '0.0050', '0.01'],
    ['1', '0.0049', '0.00'],
    ['2.5000', '865252.1633', '2163130.41'],
    ['1000000', '109302062.6448', '109302062644800.00'],
]);

test('el ajuste da el total exacto y el redondeo queda en el último ítem', function (array $importes, TipoAjuste $tipo, string $valor, string $total, array $finales) {
    $resultado = calcular(lineasDe(...$importes), $tipo, $valor);

    expect($resultado->total)->toBe($total)
        ->and($resultado->importesFinales)->toBe($finales)
        ->and(array_reduce($resultado->importesFinales, fn ($s, $i) => bcadd($s, $i, 2), '0'))->toBe($total);
})->with([
    '+20 %' => [['33.33', '33.33', '33.33'], TipoAjuste::Porcentaje, '20', '119.99', ['40.00', '40.00', '39.99']],
    '-5 %' => [['33.33', '33.33', '33.33'], TipoAjuste::Porcentaje, '-5.0000', '94.99', ['31.66', '31.66', '31.67']],
    '+10000' => [['33.33', '33.33', '33.33'], TipoAjuste::Monto, '10000', '10099.99', ['3366.66', '3366.66', '3366.67']],
    '-3500' => [['1000', '2000', '3333.33'], TipoAjuste::Monto, '-3500', '2833.33', ['447.37', '894.74', '1491.22']],
    'todo a cero' => [['10', '20'], TipoAjuste::Porcentaje, '-100', '0.00', ['0.00', '0.00']],
]);

test('un ítem en $ 0 al final sigue en $ 0', function () {
    $resultado = calcular(lineasDe('33.33', '33.33', '33.33', '0'), TipoAjuste::Porcentaje, '20');

    expect($resultado->importesFinales)->toBe(['40.00', '40.00', '39.99', '0.00']);
});

test('el redondeo nunca deja un ítem en negativo', function () {
    // Cada 0.03 redondea para arriba y la diferencia no entra en el último.
    $resultado = calcular(lineasDe('0.03', '0.03', '0.03', '0.03', '0.01'), TipoAjuste::Porcentaje, '-50');

    expect($resultado->total)->toBe('0.07')
        ->and(min($resultado->importesFinales) >= 0)->toBeTrue()
        ->and(array_reduce($resultado->importesFinales, fn ($s, $i) => bcadd($s, $i, 2), '0'))->toBe('0.07');
});

test('sin subtotal no se puede ajustar por monto, pero sí por porcentaje', function () {
    expect(fn () => calcular([], TipoAjuste::Monto, '100'))->toThrow(ErrorCalculo::class, 'subtotal $ 0')
        ->and(fn () => calcular(lineasDe('0'), TipoAjuste::Monto, '100'))->toThrow(ErrorCalculo::class)
        ->and(calcular([], TipoAjuste::Porcentaje, '20')->total)->toBe('0.00');
});

test('el ajuste no puede dejar el total en negativo', function (TipoAjuste $tipo, string $valor) {
    expect(fn () => calcular(lineasDe('100'), $tipo, $valor))->toThrow(ErrorCalculo::class, 'negativo');
})->with([[TipoAjuste::Monto, '-100.01'], [TipoAjuste::Porcentaje, '-100.01']]);
