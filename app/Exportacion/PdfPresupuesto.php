<?php

namespace App\Exportacion;

use Barryvdh\DomPDF\Facade\Pdf;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\File;

/** El DocumentoPresupuesto en PDF, con DomPDF: no necesita nada instalado en el servidor. */
class PdfPresupuesto
{
    private const FUENTE = 'DejaVu Sans';

    /** @param  array<string, mixed>  $documento  lo que arma DocumentoPresupuesto */
    public function generar(array $documento): string
    {
        File::ensureDirectoryExists(storage_path('fonts'));
        // Los de la paleta; los del usuario vienen en $documento['colores'].
        $colores = Paleta::colores();

        $pdf = Pdf::setOption([
            'defaultFont' => self::FUENTE,
            // Solo se incluyen las letras usadas: el archivo pesa mucho menos al compartirlo.
            'isFontSubsettingEnabled' => true,
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
        ])->loadView('pdf.presupuesto', ['documento' => $documento, 'colores' => $colores])
            ->setPaper('a4');

        $pdf->render();
        $this->numerarHojas($pdf->getDomPDF(), $colores['secundario']);

        return $pdf->getDomPDF()->output();
    }

    /** "Hoja X de Y" al pie: recién se sabe cuántas son después de armarlo. */
    private function numerarHojas(Dompdf $dompdf, string $color): void
    {
        $lienzo = $dompdf->getCanvas();
        $fuente = $dompdf->getFontMetrics()->getFont(self::FUENTE);
        $rgb = array_map(fn (string $par) => hexdec($par) / 255, str_split(ltrim($color, '#'), 2));

        $lienzo->page_text($lienzo->get_width() / 2 - 32, $lienzo->get_height() - 30, 'Hoja {PAGE_NUM} de {PAGE_COUNT}', $fuente, 9, $rgb);
    }
}
