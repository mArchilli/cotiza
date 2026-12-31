<?php

namespace App\Presupuestos;

use App\Enums\TipoItem;
use App\Models\Item;
use App\Models\ItemPrecio;
use App\Models\Presupuesto;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class BuscadorCatalogo
{
    public const MINIMO = 2;

    private const MAXIMO = 15;

    /** @return list<array<string, mixed>> */
    public function buscar(Presupuesto $presupuesto, string $texto): array
    {
        $texto = trim($texto);

        if (mb_strlen($texto) < self::MINIMO) {
            return [];
        }

        $items = preg_match('/^\d+(\.\d*)*$/D', $texto) ? $this->porCodigo($texto) : $this->porDesignacion($texto);

        $ids = $items->pluck('id');
        $precios = ItemPrecio::where('preciario_version_id', $presupuesto->preciario_version_id)
            ->whereIn('item_id', $ids)->pluck('precio_unitario', 'item_id');
        $agregados = $presupuesto->items()->whereIn('item_id', $ids)->pluck('item_id')->flip();

        return $items->map(fn (Item $item) => [
            'item_id' => $item->id,
            'codigo' => $item->codigo,
            'designacion' => $item->designacion,
            'unidad' => $item->unidad,
            'rubro' => "{$item->rubro->numero} · {$item->rubro->nombre}",
            'subgrupo' => $item->subgrupo,
            'precio' => $precios[$item->id] ?? null,
            'agregado' => $agregados->has($item->id),
        ])->values()->all();
    }

    private function porCodigo(string $codigo): Collection
    {
        return Item::query()
            ->where('tipo', TipoItem::Partida)
            ->where('codigo', 'like', "{$codigo}%")
            ->orderByRaw('case when codigo = ? then 0 else 1 end', [$codigo])
            ->ordenados()
            ->limit(self::MAXIMO)
            ->with('rubro')
            ->get();
    }

    /**
     * Se compara en PHP, sin tildes ni mayúsculas, para no depender del cotejamiento
     * de cada base. El catálogo son unos pocos cientos de partidas.
     */
    private function porDesignacion(string $texto): Collection
    {
        $palabras = preg_split('/\s+/u', $this->plano($texto), -1, PREG_SPLIT_NO_EMPTY);

        $ids = Item::query()
            ->where('tipo', TipoItem::Partida)
            ->ordenados()
            ->get(['id', 'designacion'])
            ->filter(function (Item $item) use ($palabras) {
                $designacion = $this->plano($item->designacion);

                return collect($palabras)->every(fn (string $palabra) => str_contains($designacion, $palabra));
            })
            ->take(self::MAXIMO)
            ->pluck('id');

        return Item::whereKey($ids)->ordenados()->with('rubro')->get();
    }

    private function plano(string $texto): string
    {
        return Str::lower(Str::ascii($texto));
    }
}
