<?php

namespace App\Http\Controllers;

use App\Enums\TipoHonorarios;
use App\Models\Presupuesto;
use App\Presupuestos\HonorariosPresupuesto;
use App\Rules\Numero;
use App\Support\NumeroAR;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Los honorarios del representante técnico, opcionales en cada presupuesto. */
class PresupuestoHonorariosController extends Controller
{
    public function __construct(private HonorariosPresupuesto $honorarios) {}

    public function probar(Request $request, Presupuesto $presupuesto): JsonResponse
    {
        Gate::authorize('update', $presupuesto);

        return response()->json($this->honorarios->probar($presupuesto, ...$this->pedido($request)));
    }

    public function aplicar(Request $request, Presupuesto $presupuesto): RedirectResponse
    {
        Gate::authorize('update', $presupuesto);
        $this->honorarios->aplicar($presupuesto, ...$this->pedido($request));

        return back()->with('exito', 'Guardamos los honorarios.');
    }

    public function quitar(Presupuesto $presupuesto): RedirectResponse
    {
        Gate::authorize('update', $presupuesto);
        $this->honorarios->quitar($presupuesto);

        return back()->with('exito', 'Quitamos los honorarios.');
    }

    /** @return array{TipoHonorarios, string} */
    private function pedido(Request $request): array
    {
        $valor = $request->input('valor');

        if (is_string($valor)) {
            // "10 %" y "$ 5.000" también valen.
            $valor = str_replace('%', '', $valor);
            $request->merge(['valor' => NumeroAR::parsear($valor) ?? $valor]);
        }

        $tipo = TipoHonorarios::tryFrom((string) $request->input('tipo'));
        $reglas = $tipo === TipoHonorarios::Porcentaje
            ? [new Numero(4, 4), function (string $atributo, mixed $numero, Closure $fallar) {
                if (is_numeric($numero) && bccomp($numero, '100', 4) > 0) {
                    $fallar('El porcentaje tiene que estar entre 0 y 100.');
                }
            }]
            : [new Numero(2, 13)];

        $datos = $request->validate([
            'tipo' => ['required', Rule::enum(TipoHonorarios::class)],
            'valor' => ['bail', 'required', ...$reglas],
        ], [
            'tipo.required' => 'Elegí si es un porcentaje o un monto fijo.',
            'valor.required' => 'Escribí cuánto son los honorarios.',
        ]);

        return [TipoHonorarios::from($datos['tipo']), $datos['valor']];
    }
}
