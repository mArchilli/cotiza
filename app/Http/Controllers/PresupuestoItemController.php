<?php

namespace App\Http\Controllers;

use App\Enums\ModoPrecio;
use App\Enums\TipoItem;
use App\Http\Requests\Presupuestos\ItemManualRequest;
use App\Http\Requests\Presupuestos\ItemRequest;
use App\Models\Item;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use App\Presupuestos\BuscadorCatalogo;
use App\Presupuestos\CalculadoraPresupuesto;
use App\Presupuestos\EditorItems;
use App\Presupuestos\FichaPresupuesto;
use App\Presupuestos\LineaCalculo;
use App\Rules\Numero;
use App\Support\NumeroAR;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Endpoints JSON del editor. Solo para el dueño del presupuesto. */
class PresupuestoItemController extends Controller
{
    public function __construct(private EditorItems $editor, private FichaPresupuesto $ficha) {}

    public function catalogo(Request $request, Presupuesto $presupuesto, BuscadorCatalogo $buscador): JsonResponse
    {
        Gate::authorize('update', $presupuesto);

        return response()->json([
            'resultados' => $buscador->buscar($presupuesto, mb_substr($request->string('q')->toString(), 0, 100)),
        ]);
    }

    public function store(Request $request, Presupuesto $presupuesto): JsonResponse
    {
        Gate::authorize('update', $presupuesto);
        $datos = $request->validate([
            'item_id' => ['required', 'integer', Rule::exists('items', 'id')->where('tipo', TipoItem::Partida->value)],
        ], attributes: ['item_id' => 'ítem']);

        [$fila, $existente] = $this->editor->agregar($presupuesto, Item::findOrFail($datos['item_id']));

        return $this->respuesta($presupuesto, ['fila' => $fila->id, 'existente' => $existente]);
    }

    public function libre(ItemRequest $request, Presupuesto $presupuesto): JsonResponse
    {
        Gate::authorize('update', $presupuesto);
        $fila = $this->editor->agregarLibre($presupuesto, $request->validated());

        return $this->respuesta($presupuesto, ['fila' => $fila->id, 'existente' => false]);
    }

    /** La cuenta que se ve mientras se escribe un ítem a mano. No guarda nada. */
    public function cuentaManual(Request $request, Presupuesto $presupuesto, CalculadoraPresupuesto $calculadora): JsonResponse
    {
        Gate::authorize('update', $presupuesto);

        foreach (['cantidad', 'precio'] as $campo) {
            $request->merge([$campo => NumeroAR::parsear((string) $request->input($campo)) ?? $request->input($campo)]);
        }

        $unidad = $request->input('modo_precio') === ModoPrecio::UnitarioManual->value;
        $datos = $request->validate([
            'modo_precio' => ['required', Rule::in([ModoPrecio::UnitarioManual->value, ModoPrecio::TotalManual->value])],
            'cantidad' => ['bail', 'required', new Numero(4, 9)],
            'precio' => ['bail', 'required', $unidad ? new Numero(4, 12) : new Numero(2, 13)],
        ]);

        $total = $calculadora->importeBase(new LineaCalculo(
            ModoPrecio::from($datos['modo_precio']),
            $datos['cantidad'],
            unitarioManual: $datos['precio'],
            totalManual: $datos['precio'],
        ));

        return response()->json(['total' => $total, 'porUnidad' => FichaPresupuesto::porUnidad($total, $datos['cantidad'])]);
    }

    public function agregarManual(ItemManualRequest $request, Presupuesto $presupuesto): JsonResponse
    {
        Gate::authorize('update', $presupuesto);
        $fila = $this->editor->agregarLibre($presupuesto, $request->validated());

        return $this->respuesta($presupuesto, ['fila' => $fila->id, 'existente' => false]);
    }

    public function actualizarManual(ItemManualRequest $request, Presupuesto $presupuesto, PresupuestoItem $item): JsonResponse
    {
        Gate::authorize('update', $presupuesto);
        $this->editor->actualizarManual($presupuesto, $item, $request->validated());

        return $this->respuesta($presupuesto);
    }

    public function mover(Request $request, Presupuesto $presupuesto, PresupuestoItem $item): JsonResponse
    {
        Gate::authorize('update', $presupuesto);
        $datos = $request->validate(['posicion' => ['required', 'integer', 'min:1']], attributes: ['posicion' => 'posición']);
        $this->editor->mover($presupuesto, $item, (int) $datos['posicion']);

        return $this->respuesta($presupuesto);
    }

    public function update(ItemRequest $request, Presupuesto $presupuesto, PresupuestoItem $item): JsonResponse
    {
        Gate::authorize('update', $presupuesto);
        $this->editor->actualizar($presupuesto, $item, $request->validated());

        return $this->respuesta($presupuesto);
    }

    /** "Está bien así": da por revisado el precio sin tocarlo. */
    public function revisado(Presupuesto $presupuesto, PresupuestoItem $item): JsonResponse
    {
        Gate::authorize('update', $presupuesto);
        $this->editor->darPorRevisado($presupuesto, $item);

        return $this->respuesta($presupuesto);
    }

    public function destroy(Presupuesto $presupuesto, PresupuestoItem $item): JsonResponse
    {
        Gate::authorize('update', $presupuesto);
        $this->editor->quitar($presupuesto, $item);

        return $this->respuesta($presupuesto);
    }

    private function respuesta(Presupuesto $presupuesto, array $extra = []): JsonResponse
    {
        return response()->json($extra + $this->ficha->armar($presupuesto));
    }
}
