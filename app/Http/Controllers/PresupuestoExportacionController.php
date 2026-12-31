<?php

namespace App\Http\Controllers;

use App\Exportacion\ExcelPresupuesto;
use App\Exportacion\NombreArchivo;
use App\Exportacion\PdfPresupuesto;
use App\Models\Presupuesto;
use App\Presupuestos\DocumentoPresupuesto;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** Los archivos de un presupuesto aprobado, para su dueño. */
class PresupuestoExportacionController extends Controller
{
    private const EXCEL = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public function __construct(private DocumentoPresupuesto $documento) {}

    /** Se ve en el navegador; con ?descargar=1 se baja. */
    public function pdf(Request $request, Presupuesto $presupuesto, PdfPresupuesto $pdf): Response
    {
        Gate::authorize('exportar', $presupuesto);
        $this->darAire();

        return $this->archivo(
            $pdf->generar($this->documento->armar($presupuesto)),
            'application/pdf',
            $request->boolean('descargar') ? 'attachment' : 'inline',
            NombreArchivo::de($presupuesto->etiqueta(), $presupuesto->escuela, 'pdf'),
        );
    }

    public function excel(Presupuesto $presupuesto, ExcelPresupuesto $excel): Response
    {
        Gate::authorize('exportar', $presupuesto);
        $this->darAire();

        return $this->archivo(
            $excel->generar($this->documento->armar($presupuesto), $presupuesto->aprobado_at->toDateString()),
            self::EXCEL,
            'attachment',
            NombreArchivo::de($presupuesto->etiqueta(), $presupuesto->escuela, 'xlsx'),
        );
    }

    private function archivo(string $contenido, string $tipo, string $disposicion, string $nombre): Response
    {
        return response($contenido, 200, [
            'Content-Type' => $tipo,
            'Content-Disposition' => NombreArchivo::disposicion($disposicion, $nombre),
            'Content-Length' => strlen($contenido),
        ]);
    }

    /** Solo para estas rutas: un presupuesto grande pide más memoria y tiempo. */
    private function darAire(): void
    {
        if (ini_parse_quantity(ini_get('memory_limit')) < 512 * 1024 * 1024 && ini_get('memory_limit') !== '-1') {
            ini_set('memory_limit', '512M');
        }

        set_time_limit(120);
    }
}
