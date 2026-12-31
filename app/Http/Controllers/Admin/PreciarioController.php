<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EstadoImportacion;
use App\Enums\EstadoVersion;
use App\Http\Controllers\Controller;
use App\Models\Importacion;
use App\Models\Preciario;
use App\Models\PreciarioVersion;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PreciarioController extends Controller
{
    public function index(): Response
    {
        $preciarios = Preciario::query()
            ->orderBy('orden')
            ->with(['versiones' => fn ($versiones) => $versiones->withCount('precios')->with('cargadaPor')->latest('id')])
            ->get();

        return Inertia::render('Admin/Preciarios/Index', [
            'preciarios' => $preciarios->map(fn (Preciario $preciario) => [
                'id' => $preciario->id,
                'nombre' => $preciario->nombre,
                'versiones' => $preciario->versiones->map(fn (PreciarioVersion $version) => [
                    'id' => $version->id,
                    'estado' => $version->estado->value,
                    'mesBase' => $version->mes_base->toDateString(),
                    'archivo' => $version->nombre_archivo,
                    'cargadaPor' => $version->cargadaPor?->name,
                    'creadaAt' => $version->created_at->toIso8601String(),
                    'confirmadaAt' => $version->confirmada_at?->toIso8601String(),
                    'precios' => $version->precios_count,
                ]),
            ]),
            'pendientes' => Importacion::query()
                ->where('estado', EstadoImportacion::Pendiente)
                ->with('preciario')
                ->latest('id')
                ->get()
                ->map(fn (Importacion $importacion) => [
                    'id' => $importacion->id,
                    'preciario' => $importacion->preciario->nombre,
                    'archivo' => $importacion->nombre_original,
                    'creadaAt' => $importacion->created_at->toIso8601String(),
                    // Sin mes base todavía falta elegir hoja y mes.
                    'configurada' => $importacion->mes_base !== null,
                ]),
        ]);
    }

    public function marcarVigente(PreciarioVersion $version): RedirectResponse
    {
        $version->marcarVigente();

        return back()->with('exito', 'La versión quedó vigente.');
    }

    public function eliminar(PreciarioVersion $version): RedirectResponse
    {
        if ($version->estado !== EstadoVersion::Borrador) {
            return back()->with('error', 'Solo se pueden eliminar borradores.');
        }

        $version->delete();

        return back()->with('exito', 'Se eliminó el borrador.');
    }
}
