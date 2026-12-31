<?php

namespace App\Http\Controllers;

use App\Enums\TipoAjuste;
use App\Models\Presupuesto;
use App\Presupuestos\AjustePresupuesto;
use App\Rules\Numero;
use App\Support\NumeroAR;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** "¿Querés subir o bajar el total?" Se pide sin signo: el sentido va aparte. */
class PresupuestoAjusteController extends Controller
{
    public function __construct(private AjustePresupuesto $ajuste) {}

    public function probar(Request $request, Presupuesto $presupuesto): JsonResponse
    {
        Gate::authorize('update', $presupuesto);

        return response()->json($this->ajuste->probar($presupuesto, ...$this->pedido($request)));
    }

    public function aplicar(Request $request, Presupuesto $presupuesto): RedirectResponse
    {
        Gate::authorize('update', $presupuesto);
        $this->ajuste->aplicar($presupuesto, ...$this->pedido($request));

        return back()->with('exito', 'Cambiamos el total.');
    }

    public function quitar(Presupuesto $presupuesto): RedirectResponse
    {
        Gate::authorize('update', $presupuesto);
        $this->ajuste->quitar($presupuesto);

        return back()->with('exito', 'Quitamos el ajuste.');
    }

    /** @return array{TipoAjuste, string} tipo y valor con signo */
    private function pedido(Request $request): array
    {
        $valor = $request->input('valor');

        if (is_string($valor)) {
            // "10 %" y "$ 5.000" también valen.
            $valor = str_replace('%', '', $valor);
            $request->merge(['valor' => NumeroAR::parsear($valor) ?? $valor]);
        }

        $tipo = TipoAjuste::tryFrom((string) $request->input('tipo'));
        $datos = $request->validate([
            'tipo' => ['required', Rule::enum(TipoAjuste::class)],
            'sentido' => ['required', Rule::in(['subir', 'bajar'])],
            'valor' => ['required', $tipo === TipoAjuste::Porcentaje ? new Numero(4, 4) : new Numero(2, 13)],
        ], [
            'sentido.required' => 'Elegí si querés subir o bajar.',
            'valor.required' => 'Escribí cuánto querés subir o bajar.',
        ]);

        $signo = $datos['sentido'] === 'bajar' && bccomp($datos['valor'], '0', 4) !== 0 ? '-' : '';

        return [TipoAjuste::from($datos['tipo']), $signo.$datos['valor']];
    }
}
