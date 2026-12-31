<?php

use App\Support\NumeroAR;

test('entiende el formato argentino y el punto decimal', function (string $texto, ?string $esperado) {
    expect(NumeroAR::parsear($texto))->toBe($esperado);
})->with([
    ['1.234,56', '1234.56'],
    ['1234,5', '1234.5'],
    ['1234.5', '1234.5'],
    ['1.500', '1500'],
    ['1.234.567', '1234567'],
    ['12.5', '12.5'],
    ['0.125', '0.125'],
    [',5', '0.5'],
    ['10,', '10'],
    ['$ 2.000,00', '2000.00'],
    ['-3,5', '-3.5'],
    ['1,234.56', null],
    ['12.34.56', null],
    ['1.23,4', null],
    ['1e5', null],
    ['doce', null],
    ['', null],
]);
