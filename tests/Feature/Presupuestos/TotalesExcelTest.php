<?php

use App\Enums\TipoHonorarios;
use App\Exportacion\ExcelPresupuesto;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use App\Presupuestos\CalculadoraPresupuesto;
use App\Presupuestos\DocumentoPresupuesto;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * @return array{0: array<string, mixed>, 1: list<array{0: string, 1: mixed}>} documento y filas [columna A, columna F]
 */
function excelConTotales(array $honorarios = []): array
{
    $presupuesto = Presupuesto::factory()->create($honorarios);
    PresupuestoItem::factory()->create([
        'presupuesto_id' => $presupuesto->id,
        'cantidad' => '3',
        'precio_unitario_preciario' => '1234.5678',
    ]);
    app(CalculadoraPresupuesto::class)->recalcular($presupuesto);
    $documento = app(DocumentoPresupuesto::class)->armar($presupuesto->fresh());

    $archivo = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($archivo, app(ExcelPresupuesto::class)->generar($documento, '2026-10-20'));
    $hoja = IOFactory::load($archivo)->getActiveSheet();
    unlink($archivo);

    $filas = [];
    foreach (range(1, $hoja->getHighestRow()) as $fila) {
        $importe = $hoja->getCell("F{$fila}");
        $valor = $importe->getDataType() === DataType::TYPE_NUMERIC
            ? number_format($importe->getValue(), 2, '.', '')
            : $importe->getValue();
        $filas[] = [(string) $hoja->getCell("A{$fila}")->getValue(), $valor];
    }

    return [$documento, $filas];
}

test('el resumen de arriba coincide con el bloque final y con el documento', function () {
    [$documento, $filas] = excelConTotales([
        'honorarios_tipo' => TipoHonorarios::Porcentaje, 'honorarios_valor' => '12.5',
    ]);
    $esperado = [
        ['Total de obra', $documento['totalObra']],
        ['Honorarios del representante técnico (12,5 %)', $documento['honorarios']['importe']],
        ['Total general', $documento['total']],
    ];
    $columnaA = array_column($filas, 0);
    $arriba = array_search('Total de obra', $columnaA, true);
    $abajo = max(array_keys($columnaA, 'Total de obra', true));

    // El resumen va antes de la tabla y el bloque final, después.
    expect($arriba)->toBeLessThan(array_search('Código', $columnaA, true))
        ->and($abajo)->toBeGreaterThan(array_search('Código', $columnaA, true))
        ->and(array_slice($filas, $arriba, 3))->toBe($esperado)
        ->and(array_slice($filas, $abajo, 3))->toBe($esperado)
        // El total en letras sigue sin filas vacías en el medio.
        ->and($columnaA[$abajo + 3])->toBe($documento['totalEnLetras']);
});

test('sin honorarios, el resumen y el final dicen un solo total', function () {
    [$documento, $filas] = excelConTotales();
    $columnaA = array_column($filas, 0);
    $totales = array_keys($columnaA, 'Total', true);

    expect($totales)->toHaveCount(2)
        ->and($filas[$totales[0]][1])->toBe($documento['total'])
        ->and($filas[$totales[1]][1])->toBe($documento['total'])
        ->and($totales[0])->toBeLessThan(array_search('Código', $columnaA, true))
        ->and($columnaA[$totales[1] + 1])->toBe($documento['totalEnLetras'])
        ->and($columnaA)->not->toContain('Total de obra', 'Total general');
});
