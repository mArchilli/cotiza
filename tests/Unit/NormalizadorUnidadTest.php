<?php

use App\Support\NormalizadorUnidad;

test('normaliza las variantes de unidad', function (?string $entrada, ?string $esperada) {
    expect(NormalizadorUnidad::normalizar($entrada))->toBe($esperada);
})->with([
    'grado' => ['n°', 'nº'],
    'grado en mayúscula' => ['N°', 'nº'],
    'letra o' => ['no', 'nº'],
    'ordinal' => ['nº', 'nº'],
    'ordinal separado' => ['n º', 'nº'],
    'cuadrado' => ['m²', 'm2'],
    'cuadrado en mayúscula' => ['M²', 'm2'],
    'cúbico' => ['m³', 'm3'],
    'día con tilde' => ['Día', 'dia'],
    'espacios' => ['  ml  ', 'ml'],
    'espacio duro' => ["\u{00A0}gl\u{00A0}", 'gl'],
    'mayúsculas' => ['ROLLO', 'rollo'],
    'conocida sin cambios' => ['u', 'u'],
    'mes' => [' MES ', 'mes'],
    'desconocida' => [' Bolsa ', 'bolsa'],
    'vacía' => ['   ', null],
    'null' => [null, null],
]);

test('mes es una unidad conocida', function () {
    expect(NormalizadorUnidad::CONOCIDAS)->toContain('mes');
});
