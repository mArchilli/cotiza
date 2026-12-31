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
use App\Presupuestos\EditorItems;
use App\Presupuestos\FichaPresupuesto;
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

    public function agregarManual(ItemManualRequest $request, Presupuesto $presupuesto): JsonResponse
    {
        Gate::authorize('update', $presupuesto);
        $fila = $this->editor->agregarLibre($presupuesto, $request->validated() + ['modo_precio' => ModoPrecio::TotalManual]);

        return $this->respuesta($presupuesto, ['fila' => $fila->id, 'existente' => false]);
    }

    public function actualizarManual(ItemManualRequest $request, Presupuesto $presupuesto, PresupuestoItem $item): JsonResponse
    {
        Gate::authorize('update', $presupuesto);
        $this->editor->actualizar($presupuesto, $item, $request->validated() + ['modo_precio' => ModoPrecio::TotalManual->value]);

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
