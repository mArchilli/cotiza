<?php

namespace App\Exportacion;

use App\Support\Formato;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * El DocumentoPresupuesto en Excel. Los importes van como valores y no como
 * fórmulas: con ajuste, el unitario mostrado está redondeado y cantidad ×
 * unitario podría dar centavos distintos de lo aprobado.
 */
class ExcelPresupuesto
{
    private const MONEDA = '"$" #,##0.00';

    private const COLUMNAS = [
        'A' => ['Código', 11],
        'B' => ['Designación', 55],
        'C' => ['Unidad', 9],
        'D' => ['Cantidad', 12],
        'E' => ['Precio unitario', 19],
        'F' => ['Importe', 22],
    ];

    private Worksheet $hoja;

    private int $fila = 1;

    private bool $conHonorarios = false;

    private bool $manual = false;

    /** @var array<string, string> nombre => "AARRGGBB" */
    private array $colores;

    /** @param  array<string, mixed>  $documento  lo que arma DocumentoPresupuesto */
    public function generar(array $documento, string $aprobadoEl): string
    {
        $this->colores = array_map(fn (string $color) => 'FF'.ltrim($color, '#'), Paleta::colores());
        $this->fila = 1;
        // Los del usuario: "principal", "letra" y "suave".
        foreach ($documento['colores'] as $nombre => $color) {
            $this->colores[$nombre] = 'FF'.ltrim($color, '#');
        }

        $libro = new Spreadsheet;
        $libro->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $libro->getDefaultStyle()->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $this->hoja = $libro->getActiveSheet()->setTitle('Presupuesto');

        foreach (self::COLUMNAS as $letra => [, $ancho]) {
            $this->hoja->getColumnDimension($letra)->setWidth($ancho);
        }

        $this->conHonorarios = $documento['honorarios'] !== null;
        $this->manual = $documento['manual'];
        $this->encabezado($documento);
        $this->resumen($documento);
        $filaTitulos = $this->titulos();
        array_map($this->rubro(...), $documento['rubros']);
        array_map($this->item(...), $documento['items']);
        $this->pie($documento, $aprobadoEl);
        $this->impresion($filaTitulos);

        ob_start();
        (new Xlsx($libro))->save('php://output');
        $libro->disconnectWorksheets();

        return ob_get_clean();
    }

    private function encabezado(array $documento): void
    {
        $this->titulo($documento['emisor'], 16, 60);

        if ($documento['emisorPersona'] !== null) {
            $this->titulo($documento['emisorPersona'], 11, 100, false);
        }

        $this->titulo('Presupuesto '.$documento['etiqueta'], 13, 90);

        $this->fila++;

        // Los opcionales, solo si están cargados.
        $datos = array_filter([
            'Escuela' => $documento['escuela'],
            'Dirección' => $documento['direccion'],
            'Localidad' => $documento['localidad'],
            'Fecha' => Formato::dia($documento['fecha']),
            'Plazo de obra' => $documento['plazoObra'],
            'Preciario' => $documento['preciario'],
            'Mes base' => $this->manual ? null : Formato::mes($documento['mesBase']),
        ]);

        foreach ($datos as $nombre => $valor) {
            $this->texto('A', $nombre);
            // "Plazo de obra" no entra en el ancho de la columna de códigos.
            $this->hoja->getStyle("A{$this->fila}")->getAlignment()->setShrinkToFit(true);
            $this->texto('B', (string) $valor);
            $this->unir("B{$this->fila}:F{$this->fila}", (string) $valor, 100);
            $this->hoja->getStyle("B{$this->fila}")->getFont()->setBold(true);
            $this->fila++;
        }

        $this->fila++;
    }

    /** Una línea de la franja de arriba, con el color de quien emite. */
    private function titulo(string $texto, int $tamano, int $largo, bool $negrita = true): void
    {
        $this->texto('A', $texto);
        $this->unir("A{$this->fila}:F{$this->fila}", $texto, $largo);
        $this->pintar('principal', 'letra');
        $this->hoja->getStyle("A{$this->fila}")->getFont()->setBold($negrita)->setSize($tamano);
        $this->fila++;
    }

    /** Los totales arriba: en la primera hoja aunque el bloque del final quede partido. */
    private function resumen(array $documento): void
    {
        // Igual que al final: sin honorarios es un solo "Total".
        if ($this->conHonorarios) {
            $this->parcial('Total de obra', $documento['totalObra']);
            $this->honorarios($documento);
        }
        $this->parcial($this->conHonorarios ? 'Total general' : 'Total', $documento['total']);
        $this->fila++;
    }

    private function honorarios(array $documento): void
    {
        if (! $this->conHonorarios) {
            return;
        }

        $porcentaje = $documento['honorarios']['porcentaje'];
        $this->parcial(
            'Honorarios del representante técnico'.($porcentaje === null ? '' : ' ('.Formato::cantidad($porcentaje).' %)'),
            $documento['honorarios']['importe'],
        );
    }

    private function titulos(): int
    {
        // A mano, las dos primeras son el número y la descripción.
        $propios = $this->manual ? ['A' => 'N°', 'B' => 'Descripción'] : [];

        foreach (self::COLUMNAS as $letra => [$titulo]) {
            $this->texto($letra, $propios[$letra] ?? $titulo);
        }

        $estilo = $this->hoja->getStyle("A{$this->fila}:F{$this->fila}");
        $estilo->getFont()->setBold(true);
        $this->pintar('principal', 'letra');
        $this->hoja->getStyle("D{$this->fila}:F{$this->fila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        // Queda fijo al desplazarse.
        $this->hoja->freezePane('A'.($this->fila + 1));

        return $this->fila++;
    }

    private function rubro(array $rubro): void
    {
        $nombre = ($rubro['numero'] === null ? '' : $rubro['numero'].' · ').$rubro['nombre'];
        $this->texto('A', $nombre);
        $this->unir("A{$this->fila}:F{$this->fila}", $nombre, 100);
        $estilo = $this->hoja->getStyle("A{$this->fila}:F{$this->fila}");
        $estilo->getFont()->setBold(true);
        $this->pintar('suave');
        $this->linea('principal');
        $this->fila++;

        array_map($this->item(...), $rubro['items']);

        $this->texto('B', 'Subtotal del rubro');
        $this->texto('D', 'Incidencia');
        $this->numero('E', bcdiv($rubro['incidencia'], '100', 4), '0.00%');
        $this->importe('F', $rubro['subtotal']);
        $this->hoja->getStyle("A{$this->fila}:F{$this->fila}")->getFont()->setBold(true);
        $this->linea('principal');
        $this->fila++;
    }

    private function item(array $item): void
    {
        if ($this->manual) {
            $this->numero('A', (string) $item['numero'], '0');
            $this->hoja->getStyle("A{$this->fila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        } else {
            $this->texto('A', (string) $item['codigo']);
        }

        $this->texto('B', $item['designacion']);
        $this->texto('C', (string) $item['unidad']);
        $this->cantidad('D', $item['cantidad']);
        $this->importe('E', $item['precioUnitario']);
        $this->importe('F', $item['importe']);
        $this->hoja->getStyle("B{$this->fila}")->getAlignment()->setWrapText(true);
        $this->linea('bordeSuave');
        $this->fila++;
    }

    private function pie(array $documento, string $aprobadoEl): void
    {
        $this->fila++;
        // De acá al total en letras, sin filas vacías en el medio.
        if ($this->conHonorarios) {
            $this->parcial('Total de obra', $documento['totalObra']);
            $this->honorarios($documento);
        }

        $this->texto('A', $this->conHonorarios ? 'Total general' : 'Total');
        $this->importe('F', $documento['total']);
        $this->hoja->getStyle("A{$this->fila}:F{$this->fila}")->getFont()->setBold(true)->setSize(14);
        $this->pintar('principal', 'letra');
        $this->fila++;

        $this->texto('A', $documento['totalEnLetras']);
        $this->unir("A{$this->fila}:F{$this->fila}", $documento['totalEnLetras'], 115);
        $this->fila += 2;

        $this->texto('A', 'Importes según presupuesto aprobado el '.Formato::dia($aprobadoEl));
        $this->hoja->getStyle("A{$this->fila}")->getFont()->setItalic(true)->getColor()->setARGB($this->colores['secundario']);
    }

    private function parcial(string $nombre, string $importe): void
    {
        $this->texto('A', $nombre);
        $this->importe('F', $importe);
        $this->hoja->getStyle("A{$this->fila}:F{$this->fila}")->getFont()->setBold(true)->setSize(12);
        $this->linea('bordeSuave');
        $this->fila++;
    }

    private function impresion(int $filaTitulos): void
    {
        $this->hoja->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd($filaTitulos, $filaTitulos);
        $this->hoja->getPageMargins()->setTop(0.6)->setBottom(0.7)->setLeft(0.5)->setRight(0.5);
        $this->hoja->getHeaderFooter()->setOddFooter('&CHoja &P de &N');
    }

    /** Siempre como texto: nada de lo que escribió una persona se toma como fórmula. */
    private function texto(string $columna, string $valor): void
    {
        $this->hoja->setCellValueExplicit($columna.$this->fila, $valor, DataType::TYPE_STRING);
    }

    /** Excel guarda los números como float: con 2 a 4 decimales se leen exactos. */
    private function numero(string $columna, string $valor, string $formato): void
    {
        $this->hoja->setCellValueExplicit($columna.$this->fila, (float) $valor, DataType::TYPE_NUMERIC);
        $this->hoja->getStyle($columna.$this->fila)->getNumberFormat()->setFormatCode($formato);
    }

    private function importe(string $columna, ?string $valor): void
    {
        if ($valor !== null) {
            $this->numero($columna, $valor, self::MONEDA);
        }
    }

    private function cantidad(string $columna, ?string $valor): void
    {
        if ($valor === null) {
            return;
        }

        // Con "#,##0.####" un entero se vería "3,".
        $decimales = strlen(rtrim(substr(strrchr(bcadd($valor, '0', 4), '.'), 1), '0'));
        $this->numero($columna, $valor, $decimales === 0 ? '#,##0' : '#,##0.'.str_repeat('0', $decimales));
    }

    /** Excel no ajusta solo el alto de las celdas unidas. */
    private function unir(string $rango, string $texto, int $letrasPorRenglon): void
    {
        $this->hoja->mergeCells($rango);
        $this->hoja->getStyle($rango)->getAlignment()->setWrapText(true);
        $renglones = (int) ceil(mb_strlen($texto) / $letrasPorRenglon);

        if ($renglones > 1) {
            $this->hoja->getRowDimension($this->fila)->setRowHeight($renglones * 15);
        }
    }

    /** Fondo de toda la fila y, si va, color de la letra. */
    private function pintar(string $fondo, ?string $letra = null): void
    {
        $estilo = $this->hoja->getStyle("A{$this->fila}:F{$this->fila}");
        $estilo->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($this->colores[$fondo]);

        if ($letra !== null) {
            $estilo->getFont()->getColor()->setARGB($this->colores[$letra]);
        }
    }

    private function linea(string $color): void
    {
        $this->hoja->getStyle("A{$this->fila}:F{$this->fila}")->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB($this->colores[$color]);
    }
}
