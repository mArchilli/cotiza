<?php

namespace Tests\Support;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use ZipArchive;

/** Planillas sintéticas y chicas con la forma de las reales. Nunca usar los archivos reales. */
class Planillas
{
    /**
     * Encabezado en dos filas, como los reales. Las filas de datos arrancan en la 6.
     * Cada fila es [RUBRO, ITEM, DESIGNACION, Unid., Precio Unitario].
     *
     * @return list<list<mixed>>
     */
    public static function filas(array $datos, ?string $mesBase = 'MES BASE: SEPTIEMBRE 2026'): array
    {
        return [
            ['COMPUTO Y PRESUPUESTO OFICIAL', null, null, null, null, $mesBase],
            [],
            [],
            ['RUBRO', 'ITEM', 'DESIGNACION DE LAS OBRAS', 'Cómputo', null, 'Presupuesto'],
            [null, null, null, 'Unid.', 'Cant.', 'Precio Unitario'],
            ...array_map(fn (array $f) => $f === [] ? [] : [$f[0] ?? null, $f[1] ?? null, $f[2] ?? null, $f[3] ?? null, null, $f[4] ?? null], $datos),
        ];
    }

    /** Un catálogo mínimo que ejercita toda la jerarquía. */
    public static function basico(): array
    {
        return [
            ['1', null, 'TRABAJOS PREPARATORIOS'],
            ['1.1', null, 'Limpieza de terreno', 'm2', 100.5],
            ['1.2', null, 'DEMOLICIONES'],
            [null, '1', 'Demolición manual', 'm3', 200],
            ['1.4', '1', 'Cerco de obra', 'ml', 300],
            [null, '2', 'Obrador', 'u', 400],
            ['7', null, 'MARMOLERIA'],
            [null, '1', 'Mesada de granito', 'm2', 500],
            [null, null, 'GRIFERIAS'],
            [null, '2', 'Canilla', 'n°', 600],
            [],
            ['COSTO'],
            ['PLANILLA RESUMEN'],
            ['1', null, 'TRABAJOS PREPARATORIOS'],
        ];
    }

    /**
     * Escribe un .xlsx. Un texto que empieza con "=" es una fórmula; el par
     * [fórmula, valor] deja ese valor como guardado, sin recalcular.
     */
    public static function xlsx(array $filas, string $hoja = 'PRESUPUESTO BASE'): string
    {
        $libro = new Spreadsheet;
        $planilla = $libro->getActiveSheet()->setTitle($hoja);
        $libro->createSheet()->setTitle('DATOS');

        $guardados = [];

        foreach ($filas as $f => $celdas) {
            foreach ($celdas as $c => $valor) {
                if ($valor === null) {
                    continue;
                }

                $celda = $planilla->getCell([$c + 2, $f + 1]);

                if (is_array($valor)) {
                    $celda->setValueExplicit($valor[0], DataType::TYPE_FORMULA);
                    $guardados[$celda->getCoordinate()] = $valor[1];
                } elseif (is_string($valor) && ! str_starts_with($valor, '=')) {
                    $celda->setValueExplicit($valor, DataType::TYPE_STRING);
                } else {
                    $celda->setValue($valor);
                }
            }
        }

        $archivo = self::ruta('xlsx');
        $escritor = new Xlsx($libro);
        $escritor->setPreCalculateFormulas(false);
        $escritor->save($archivo);
        self::guardarValores($archivo, $guardados);

        return $archivo;
    }

    /**
     * PhpSpreadsheet escribe las fórmulas sin valor. Excel guarda además el
     * último resultado: se agrega a mano en el XML de la hoja.
     */
    private static function guardarValores(string $archivo, array $guardados): void
    {
        $zip = new ZipArchive;
        $zip->open($archivo);
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');

        foreach ($guardados as $coordenada => $valor) {
            $tipo = match (true) {
                ! is_string($valor) => '',
                str_starts_with($valor, '#') => ' t="e"',
                default => ' t="str"',
            };

            $xml = preg_replace_callback(
                '/<c r="'.$coordenada.'"([^>]*)>(<f>.*?<\/f>)(<v>.*?<\/v>)?<\/c>/s',
                fn (array $m) => '<c r="'.$coordenada.'"'.$tipo.'>'.$m[2].'<v>'.htmlspecialchars((string) $valor, ENT_XML1).'</v></c>',
                $xml,
            );
        }

        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        $zip->close();
    }

    public static function csv(array $filas, string $separador = ';', string $codificacion = 'UTF-8'): string
    {
        $flujo = fopen('php://temp', 'r+');

        foreach ($filas as $celdas) {
            fputcsv($flujo, $celdas, $separador, '"', '');
        }

        rewind($flujo);
        $archivo = self::ruta('csv');
        file_put_contents($archivo, mb_convert_encoding(stream_get_contents($flujo), $codificacion, 'UTF-8'));

        return $archivo;
    }

    public static function borrarTemporales(): void
    {
        array_map(unlink(...), glob(sys_get_temp_dir().'/cotiza-prueba-*'));
    }

    private static function ruta(string $extension): string
    {
        return sys_get_temp_dir().'/cotiza-prueba-'.bin2hex(random_bytes(6)).".{$extension}";
    }
}
