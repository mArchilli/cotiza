<?php

namespace App\Http\Controllers;

use App\Models\Presupuesto;
use App\Presupuestos\AprobacionPresupuesto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PresupuestoAprobacionController extends Controller
{
    public function aprobar(Request $request, Presupuesto $presupuesto, AprobacionPresupuesto $aprobacion): RedirectResponse
    {
        Gate::authorize('update', $presupuesto);
        $datos = $request->validate(['total' => ['required', 'regex:/^\d+(\.\d{1,2})?$/']]);
        $aprobacion->aprobar($presupuesto, $datos['total']);

        return redirect()->route('presupuestos.vista-previa', $presupuesto)->with('exito', 'Aprobaste el presupuesto.');
    }

    public function reabrir(Presupuesto $presupuesto, AprobacionPresupuesto $aprobacion): RedirectResponse
    {
        Gate::authorize('reabrir', $presupuesto);
        $aprobacion->reabrir($presupuesto);

        return redirect()->route('presupuestos.show', $presupuesto)
            ->with('exito', 'Ya podés editarlo. Cuando termines, volvé a aprobarlo.');
    }
}
