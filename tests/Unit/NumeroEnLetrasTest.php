<?php

use App\Support\NumeroEnLetras;

test('números en letras', function (int $numero, string $letras) {
    expect(NumeroEnLetras::entero($numero))->toBe($letras);
})->with([
    'cero' => [0, 'cero'],
    'unidad' => [7, 'siete'],
    'uno' => [1, 'uno'],
    'dieciséis' => [16, 'dieciséis'],
    'veintiuno' => [21, 'veintiuno'],
    'veintidós' => [22, 'veintidós'],
    'decena redonda' => [30, 'treinta'],
    'decena y unidad' => [31, 'treinta y uno'],
    'cien' => [100, 'cien'],
    'ciento uno' => [101, 'ciento uno'],
    'quinientos' => [500, 'quinientos'],
    'setecientos' => [700, 'setecientos'],
    'novecientos noventa y nueve' => [999, 'novecientos noventa y nueve'],
    'mil' => [1000, 'mil'],
    'mil uno' => [1001, 'mil uno'],
    'veintiún mil' => [21000, 'veintiún mil'],
    'treinta y un mil' => [31000, 'treinta y un mil'],
    'ciento un mil' => [101000, 'ciento un mil'],
    'cien mil' => [100000, 'cien mil'],
    'un millón' => [1000000, 'un millón'],
    'un millón doscientos mil' => [1200000, 'un millón doscientos mil'],
    'veintiún millones' => [21000000, 'veintiún millones'],
    'mil millones' => [1000000000, 'mil millones'],
    'dos mil quinientos millones' => [2500000000, 'dos mil quinientos millones'],
    'un billón' => [1000000000000, 'un billón'],
]);

test('importes con centavos', function (string $importe, string $texto) {
    expect(NumeroEnLetras::pesos($importe))->toBe($texto);
})->with([
    ['1200000.50', 'Son pesos un millón doscientos mil con 50/100'],
    ['0', 'Son pesos cero con 00/100'],
    ['0.07', 'Son pesos cero con 07/100'],
    ['21.00', 'Son pesos veintiuno con 00/100'],
    ['7866521.85', 'Son pesos siete millones ochocientos sesenta y seis mil quinientos veintiuno con 85/100'],
]);
