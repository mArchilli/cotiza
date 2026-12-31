<?php

namespace App\Http\Middleware;

use App\Enums\ModoPresupuesto;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/** Las rutas que solo valen para un modo: el catálogo no va con lo cargado a mano, ni al revés. */
class SoloModo
{
    public function handle(Request $request, Closure $next, string $modo): Response
    {
        $presupuesto = $request->route('presupuesto');
        // Primero el dueño: a otra persona no se le cuenta ni el modo.
        Gate::authorize('view', $presupuesto);

        if ($presupuesto->modo === ModoPresupuesto::from($modo)) {
            return $next($request);
        }

        $mensaje = $presupuesto->esManual()
            ? 'Este presupuesto está cargado a mano: no usa preciario.'
            : 'Este presupuesto usa un preciario: sus ítems se cargan de otra forma.';

        return $request->expectsJson()
            ? response()->json(['message' => $mensaje, 'errors' => ['modo' => [$mensaje]]], 422)
            : back()->with('error', $mensaje);
    }
}
