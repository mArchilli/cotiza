<?php

namespace App\Importacion;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;

/** Lee un .xlsx o un .csv y devuelve sus filas como arrays. */
class LectorPlanilla
{
    public function leer(string $archivo, ?string $hoja = null): Planilla
    {
        if (! is_file($archivo)) {
            throw new ErrorImportacion("No existe el archivo {$archivo}.");
        }

        return match (strtolower(pathinfo($archivo, PATHINFO_EXTENSION))) {
            'xlsx' => $this->leerXlsx($archivo, $hoja),
            'csv', 'txt' => $this->leerCsv($archivo),
            default => throw new ErrorImportacion('Solo se pueden importar archivos .xlsx o .csv.'),
        };
    }

    /** @return list<string> nombres de las hojas de un .xlsx */
    public function hojas(string $archivo): array
    {
        $lector = new Xlsx;

        if (! is_file($archivo) || ! $lector->canRead($archivo)) {
            throw new ErrorImportacion('El archivo no es un Excel .xlsx válido.');
        }

        return $lector->listWorksheetNames($archivo);
    }

    private function leerXlsx(string $archivo, ?string $hoja): Planilla
    {
        $hojas = $this->hojas($archivo);
        $lector = new Xlsx;
        $buscada = mb_strtolower(trim((string) $hoja));
        $nombre = collect($hojas)->first(fn (string $h) => mb_strtolower(trim($h)) === $buscada);

        if ($nombre === null) {
            throw new ErrorImportacion(
                ($buscada === '' ? 'Falta indicar la hoja.' : "El archivo no tiene la hoja \"{$hoja}\".")
                .' Hojas disponibles: '.implode(', ', array_map(fn (string $h) => "\"{$h}\"", $hojas)).'.'
            );
        }

        // Solo la hoja pedida y sin estilos: los archivos reales son grandes.
        $lector->setReadDataOnly(true);
        $lector->setLoadSheetsOnly([$nombre]);

        $planilla = $lector->load($archivo)->getSheetByName($nombre);
        $filas = [];

        foreach ($planilla->getCellCollection()->getCoordinates() as $coordenada) {
            [$columna, $fila] = Coordinate::coordinateFromString($coordenada);
            $valor = $this->valorDe($planilla->getCell($coordenada));

            if ($valor !== null) {
                $filas[(int) $fila][Coordinate::columnIndexFromString($columna) - 1] = $valor;
            }
        }

        ksort($filas);

        return new Planilla($filas);
    }

    /** En las fórmulas se usa el valor que dejó guardado Excel: nunca se recalcula. */
    private function valorDe(Cell $celda): string|int|float|ErrorCelda|null
    {
        $valor = $celda->getValue();

        if ($celda->getDataType() === DataType::TYPE_FORMULA) {
            $valor = $celda->getOldCalculatedValue();

            if ($valor === null) {
                return new ErrorCelda('fórmula sin valor guardado');
            }

            if (is_string($valor) && array_key_exists($valor, DataType::getErrorCodes())) {
                return new ErrorCelda($valor);
            }
        } elseif ($celda->getDataType() === DataType::TYPE_ERROR) {
            return new ErrorCelda((string) $valor);
        }

        return match (true) {
            is_int($valor), is_float($valor) => $valor,
            $valor instanceof RichText => $valor->getPlainText(),
            trim((string) $valor) === '' => null,
            default => (string) $valor,
        };
    }

    private function leerCsv(string $archivo): Planilla
    {
        $texto = file_get_contents($archivo);
        $texto = str_starts_with($texto, "\xEF\xBB\xBF") ? substr($texto, 3) : $texto;

        if (! mb_check_encoding($texto, 'UTF-8')) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
        }

        $separador = $this->separadorDe($texto);

        $flujo = fopen('php://temp', 'r+');
        fwrite($flujo, $texto);
        rewind($flujo);

        $filas = [];

        for ($numero = 1; ($celdas = fgetcsv($flujo, null, $separador, '"', '')) !== false; $numero++) {
            $celdas = array_filter($celdas, fn (?string $celda) => trim((string) $celda) !== '');

            if ($celdas !== []) {
                $filas[$numero] = array_map($this->celdaCsv(...), $celdas);
            }
        }

        fclose($flujo);

        return new Planilla($filas, puntoDeMiles: $separador === ';');
    }

    private function celdaCsv(string $celda): string|ErrorCelda
    {
        return array_key_exists(trim($celda), DataType::getErrorCodes())
            ? new ErrorCelda(trim($celda))
            : $celda;
    }

    /** Se decide con la fila de encabezados, que no tiene números con comas. */
    private function separadorDe(string $texto): string
    {
        $lineas = preg_split('/\R/', $texto);
        $encabezado = collect($lineas)->first(
            fn (string $linea) => stripos($linea, 'RUBRO') !== false && stripos($linea, 'ITEM') !== false
        ) ?? implode("\n", array_slice($lineas, 0, 20));

        return substr_count($encabezado, ';') >= substr_count($encabezado, ',') ? ';' : ',';
    }
}
