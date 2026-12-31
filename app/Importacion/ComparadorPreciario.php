<?php

namespace App\Importacion;

use App\Enums\TipoItem;
use App\Models\Item;
use App\Models\Preciario;
use App\Models\Rubro;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Compara lo parseado con el catálogo y la versión vigente. Solo lee la base. */
class ComparadorPreciario
{
    public function comparar(
        ResultadoParseo $parseo,
        Preciario $preciario,
        bool $aplicarSugerencias = false,
        bool $actualizarCatalogo = false,
    ): Comparacion {
        $catalogo = Item::query()->ordenados()->get()->keyBy('codigo');
        $porDesignacion = $catalogo->groupBy(fn (Item $item) => $this->espacios($item->designacion));
        $version = $preciario->versionVigente()->first();
        $precios = $version ? $version->precios()->get()->pluck('precio_unitario', 'item_id') : collect();

        $items = $conflictos = $cambios = [];

        foreach ($parseo->items as $item) {
            $actual = $catalogo->get($item->codigo);

            if ($actual && $this->plano($actual->designacion) !== $this->plano($item->designacion)) {
                $sugerido = $this->sugerir($item, $porDesignacion);
                // Con sugerencia solo se resuelve usándola; sin ella, aceptando el texto nuevo.
                $resuelto = $sugerido ? $aplicarSugerencias : $actualizarCatalogo;

                $conflictos[] = new Conflicto($item->codigo, $item->fila, $actual->designacion, $item->designacion, $sugerido, $resuelto);

                if ($sugerido && $aplicarSugerencias) {
                    $item = $item->conCodigo($sugerido);
                }
            }

            $items[] = $item;
        }

        $nuevos = $preciosCambiados = [];

        foreach ($items as $item) {
            $actual = $catalogo->get($item->codigo);

            if (! $actual) {
                $nuevos[] = $item;

                continue;
            }

            $conflictivo = $this->plano($actual->designacion) !== $this->plano($item->designacion);

            if (! $conflictivo && $this->espacios($actual->designacion) !== $this->espacios($item->designacion)) {
                $cambios[] = $this->cambio($item->codigo, 'designacion', $actual->designacion, $item->designacion);
            }

            if ($item->tipo !== $actual->tipo) {
                $cambios[] = $this->cambio($item->codigo, 'tipo', $actual->tipo->value, $item->tipo->value);
            }

            if ($item->tipo === TipoItem::Partida && $item->unidad !== $actual->unidad) {
                $cambios[] = $this->cambio($item->codigo, 'unidad', (string) $actual->unidad, (string) $item->unidad);
            }

            $anterior = $precios->get($actual->id);

            if ($anterior !== null && $item->precio !== null && bccomp($anterior, $item->precio, 4) !== 0) {
                $preciosCambiados[] = [
                    'codigo' => $item->codigo,
                    'anterior' => $anterior,
                    'nuevo' => $item->precio,
                    'porcentaje' => $this->porcentaje($anterior, $item->precio),
                ];
            }
        }

        $rubros = Rubro::query()->get()->keyBy('numero');
        $rubrosNuevos = [];

        foreach ($parseo->rubros as $rubro) {
            $actual = $rubros->get($rubro->numero);

            if (! $actual) {
                $rubrosNuevos[] = $rubro;
            } elseif ($this->espacios($actual->nombre) !== $this->espacios($rubro->nombre)) {
                $cambios[] = $this->cambio((string) $rubro->numero, 'rubro', $actual->nombre, $rubro->nombre);
            }
        }

        $enArchivo = collect($items)->groupBy('codigo');

        return new Comparacion(
            items: $items,
            rubrosNuevos: $rubrosNuevos,
            itemsNuevos: $nuevos,
            faltantes: $catalogo
                ->reject(fn (Item $item) => $enArchivo->has($item->codigo))
                ->map(fn (Item $item) => ['codigo' => $item->codigo, 'designacion' => $item->designacion])
                ->values()->all(),
            cambiosPrecio: $preciosCambiados,
            cambios: $cambios,
            conflictos: $conflictos,
            repetidos: $enArchivo
                ->filter(fn (Collection $grupo) => $grupo->count() > 1)
                ->map(fn (Collection $grupo) => $grupo->pluck('fila')->all())
                ->all(),
            versionVigente: $version,
        );
    }

    /**
     * El código de otro ítem del catálogo con la misma designación exacta. Si hay
     * varios, se prefiere el del mismo ítem padre y subgrupo; ante la duda, ninguno.
     */
    private function sugerir(ItemParseado $item, Collection $porDesignacion): ?string
    {
        $candidatos = $porDesignacion->get($this->espacios($item->designacion), collect())
            ->filter(fn (Item $otro) => $otro->codigo !== $item->codigo && $otro->tipo === $item->tipo);

        $padre = fn (string $codigo) => Str::beforeLast($codigo, '.');
        $hermanos = $candidatos->filter(fn (Item $otro) => $padre($otro->codigo) === $padre($item->codigo));

        if ($hermanos->isNotEmpty()) {
            $candidatos = $hermanos->count() > 1
                ? $hermanos->where('subgrupo', $item->subgrupo)
                : $hermanos;
        }

        return $candidatos->count() === 1 ? $candidatos->first()->codigo : null;
    }

    private function espacios(string $texto): string
    {
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $texto));
    }

    /** Ignora diferencias de forma: mayúsculas, tildes, espacios y punto final. */
    private function plano(string $texto): string
    {
        return rtrim(preg_replace('/\s+/', '', strtolower(Str::ascii($texto))), '.');
    }

    private function porcentaje(string $anterior, string $nuevo): ?string
    {
        if (bccomp($anterior, '0', 4) === 0) {
            return null;
        }

        return Decimal::redondear(bcdiv(bcmul(bcsub($nuevo, $anterior, 4), '100', 4), $anterior, 6), 2);
    }

    /** @return array{codigo: string, campo: string, anterior: string, nuevo: string} */
    private function cambio(string $codigo, string $campo, string $anterior, string $nuevo): array
    {
        return compact('codigo', 'campo', 'anterior', 'nuevo');
    }
}
