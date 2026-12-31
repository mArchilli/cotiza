<?php

namespace App\Http\Controllers;

use App\Models\Preciario;
use App\Models\Presupuesto;
use App\Presupuestos\CambiadorPreciario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Cambio de preciario y actualización de precios. Solo para el dueño del presupuesto. */
class PresupuestoPreciarioController extends Controller
{
    public function vistaPrevia(Request $request, Presupuesto $presupuesto, CambiadorPreciario $cambiador): JsonResponse
    {
        Gate::authorize('update', $presupuesto);

        return response()->json($cambiador->vistaPrevia($presupuesto, $this->destino($request)));
    }

    public function aplicar(Request $request, Presupuesto $presupuesto, CambiadorPreciario $cambiador): RedirectResponse
    {
        Gate::authorize('update', $presupuesto);
        $datos = $request->validate(['version_id' => ['required', 'integer']]);
        $destino = $this->destino($request);
        $actualiza = $destino->id === $presupuesto->preciario_id;

        $revisar = $cambiador->aplicar($presupuesto, $destino, (int) $datos['version_id']);

        $mes = $presupuesto->version->mes_base->locale('es')->translatedFormat('F Y');
        $mensaje = $actualiza
            ? "Actualizamos los precios al mes base {$mes}."
            : "El presupuesto ahora usa {$destino->nombre}, mes base {$mes}.";

        if ($revisar > 0) {
            $mensaje .= $revisar === 1 ? ' Quedó 1 ítem para revisar.' : " Quedaron {$revisar} ítems para revisar.";
        }

        return redirect()->route('presupuestos.show', $presupuesto)->with('exito', $mensaje);
    }

    private function destino(Request $request): Preciario
    {
        $datos = $request->validate(
            ['preciario_id' => ['required', 'integer', 'exists:preciarios,id']],
            attributes: ['preciario_id' => 'preciario'],
        );

        return Preciario::findOrFail($datos['preciario_id']);
    }
}
