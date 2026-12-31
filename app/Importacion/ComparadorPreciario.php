<?php

namespace App\Importacion;

use App\Enums\TipoItem;
use App\Models\Item;
use App\Models\Preciario;
use App\Models\Rubro;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Compara lo parseado con el catálogo y la versión vigente, aplicando las
 * decisiones tomadas. Solo lee la base.
 */
class ComparadorPreciario
{
    public function comparar(ResultadoParseo $parseo, Preciario $preciario, Decisiones $decisiones = new Decisiones): Comparacion
    {
        $catalogo = Item::query()->ordenados()->get()->keyBy('codigo');
        $porDesignacion = $catalogo->groupBy(fn (Item $item) => $this->espacios($item->designacion));
        $version = $preciario->versionVigente()->first();
        $precios = $version ? $version->precios()->get()->pluck('precio_unitario', 'item_id') : collect();

        [$items, $conflictos] = $this->resolverConflictos($parseo, $catalogo, $porDesignacion, $decisiones);
        [$items, $grupos] = $this->resolverRepetidos($items, $porDesignacion, $decisiones);

        $nuevos = $cambiosPrecio = $cambios = $actualizar = [];

        foreach ($items as $item) {
            $actual = $catalogo->get($item->codigo);

            if (! $actual) {
                $nuevos[] = $item;

                continue;
            }

            if ($this->difiere($actual, $item)) {
                // Conflicto: solo pisa el catálogo si se eligió expresamente.
                if (($decisiones->conflictos[$item->fila] ?? null) === Decisiones::ACTUALIZAR) {
                    $actualizar[$item->fila] = true;
                }
            } else {
                $propios = $this->cambiosDe($actual, $item);
                array_push($cambios, ...$propios);

                if ($propios !== [] && ! empty($decisiones->cambios[$item->fila])) {
                    $actualizar[$item->fila] = true;
                }
            }

            $anterior = $precios->get($actual->id);

            if ($anterior !== null && $item->precio !== null && bccomp($anterior, $item->precio, 4) !== 0) {
                $cambiosPrecio[] = [
                    'codigo' => $item->codigo,
                    'anterior' => $anterior,
                    'nuevo' => $item->precio,
                    'porcentaje' => $this->porcentaje($anterior, $item->precio),
                ];
            }
        }

        $rubros = Rubro::query()->get()->keyBy('numero');
        $rubrosNuevos = $actualizarRubros = [];

        foreach ($parseo->rubros as $rubro) {
            $actual = $rubros->get($rubro->numero);

            if (! $actual) {
                $rubrosNuevos[] = $rubro;
            } elseif ($this->espacios($actual->nombre) !== $this->espacios($rubro->nombre)) {
                $cambios[] = $this->cambio($rubro->fila, (string) $rubro->numero, 'rubro', $actual->nombre, $rubro->nombre);

                if (! empty($decisiones->rubros[$rubro->numero])) {
                    $actualizarRubros[$rubro->numero] = true;
                }
            }
        }

        $finales = collect($items)->groupBy('codigo');

        return new Comparacion(
            items: $items,
            rubrosNuevos: $rubrosNuevos,
            itemsNuevos: $nuevos,
            faltantes: $catalogo
                ->reject(fn (Item $item) => $finales->has($item->codigo))
                ->map(fn (Item $item) => ['codigo' => $item->codigo, 'designacion' => $item->designacion])
                ->values()->all(),
            cambiosPrecio: $cambiosPrecio,
            cambios: $cambios,
            conflictos: $conflictos,
            repetidos: $finales
                ->filter(fn (Collection $grupo) => $grupo->count() > 1)
                ->map(fn (Collection $grupo) => $grupo->pluck('fila')->all())
                ->all(),
            gruposRepetidos: $grupos,
            actualizar: $actualizar,
            actualizarRubros: $actualizarRubros,
            versionVigente: $version,
        );
    }

    /**
     * Las opciones del comando, convertidas en las mismas decisiones por fila
     * que se toman en pantalla.
     */
    public function decisionesPorAtajo(
        ResultadoParseo $parseo,
        Preciario $preciario,
        bool $aplicarSugerencias,
        bool $actualizarCatalogo,
    ): Decisiones {
        $decisiones = new Decisiones;

        if (! $aplicarSugerencias && ! $actualizarCatalogo) {
            return $decisiones;
        }

        foreach ($this->comparar($parseo, $preciario)->conflictos as $conflicto) {
            // Con sugerencia solo se resuelve usándola; sin ella, aceptando el texto nuevo.
            if ($conflicto->sugerido ? $aplicarSugerencias : $actualizarCatalogo) {
                $decisiones->conflictos[$conflicto->fila] = $conflicto->sugerido ? Decisiones::SUGERIDO : Decisiones::ACTUALIZAR;
            }
        }

        if ($actualizarCatalogo) {
            // Se vuelve a comparar: las filas reasignadas pueden traer cambios propios.
            foreach ($this->comparar($parseo, $preciario, $decisiones)->cambios as $cambio) {
                if ($cambio['campo'] === 'rubro') {
                    $decisiones->rubros[(int) $cambio['codigo']] = true;
                } else {
                    $decisiones->cambios[$cambio['fila']] = true;
                }
            }
        }

        return $decisiones;
    }

    /** @return array{list<ItemParseado>, list<Conflicto>} */
    private function resolverConflictos(ResultadoParseo $parseo, Collection $catalogo, Collection $porDesignacion, Decisiones $decisiones): array
    {
        $items = $conflictos = [];

        foreach ($parseo->items as $item) {
            $actual = $catalogo->get($item->codigo);

            if (! $actual || ! $this->difiere($actual, $item)) {
                $items[] = $item;

                continue;
            }

            $sugerido = $this->sugerir($item, $porDesignacion);
            $decision = $decisiones->conflictos[$item->fila] ?? null;

            if ($decision === Decisiones::SUGERIDO && ! $sugerido) {
                $decision = null;
            }

            $conflictos[] = new Conflicto($item->codigo, $item->fila, $actual->designacion, $item->designacion, $sugerido, $decision !== null, $decision);

            if ($decision !== Decisiones::OMITIR) {
                $items[] = $decision === Decisiones::SUGERIDO ? $item->conCodigo($sugerido) : $item;
            }
        }

        // Una fila que un repetido omite o reasigna ya no necesita decisión propia.
        $conflictos = $this->marcarMovidos($conflictos, $this->resolverRepetidos($items, $porDesignacion, $decisiones)[0]);

        return [$items, $conflictos];
    }

    /**
     * @param  list<Conflicto>  $conflictos
     * @param  list<ItemParseado>  $finales
     * @return list<Conflicto>
     */
    private function marcarMovidos(array $conflictos, array $finales): array
    {
        $codigoPorFila = array_column(array_map(fn (ItemParseado $i) => [$i->fila, $i->codigo], $finales), 1, 0);

        return array_map(function (Conflicto $c) use ($codigoPorFila) {
            if ($c->resuelto || ($codigoPorFila[$c->fila] ?? null) === $c->codigo) {
                return $c;
            }

            return new Conflicto($c->codigo, $c->fila, $c->designacionCatalogo, $c->designacionArchivo, $c->sugerido, true);
        }, $conflictos);
    }

    /**
     * Para cada código repetido aplica la decisión, si la hay. Se sigue hasta
     * revisar también los choques que puede crear una reasignación.
     *
     * @param  list<ItemParseado>  $items
     * @return array{list<ItemParseado>, list<array>}
     */
    private function resolverRepetidos(array $items, Collection $porDesignacion, Decisiones $decisiones): array
    {
        $grupos = [];

        while (true) {
            $grupo = collect($items)
                ->groupBy('codigo', preserveKeys: false)
                ->first(fn (Collection $filas, $codigo) => $filas->count() > 1 && ! isset($grupos[$codigo]));

            if (! $grupo) {
                return [$items, array_values($grupos)];
            }

            $codigo = $grupo->first()->codigo;
            $sugeridos = $grupo->mapWithKeys(fn (ItemParseado $i) => [$i->fila => $this->sugerir($i, $porDesignacion)])->all();
            $decision = $decisiones->repetidos[$codigo] ?? null;
            $resuelto = false;

            if ($decision && array_key_exists((int) $decision['fila'], $sugeridos)) {
                $resuelto = true;
                $restantes = [];

                foreach ($items as $item) {
                    if ($item->codigo !== $codigo || $item->fila === (int) $decision['fila']) {
                        $restantes[] = $item;

                        continue;
                    }

                    $accion = $decision['otras'][$item->fila] ?? null;

                    if ($accion === Decisiones::OMITIR) {
                        continue;
                    }

                    if ($accion === Decisiones::SUGERIDO && $sugeridos[$item->fila]) {
                        $restantes[] = $item->conCodigo($sugeridos[$item->fila]);
                    } else {
                        $restantes[] = $item;
                        $resuelto = false;
                    }
                }

                $items = $restantes;
            }

            $grupos[$codigo] = [
                'codigo' => $codigo,
                'resuelto' => $resuelto,
                'filas' => $grupo->map(fn (ItemParseado $i) => [
                    'fila' => $i->fila,
                    'designacion' => $i->designacion,
                    'precio' => $i->precio,
                    'sugerido' => $sugeridos[$i->fila],
                ])->values()->all(),
            ];
        }
    }

    /** @return list<array{fila: int, codigo: string, campo: string, anterior: string, nuevo: string}> */
    private function cambiosDe(Item $actual, ItemParseado $item): array
    {
        $cambios = [];

        if ($this->espacios($actual->designacion) !== $this->espacios($item->designacion)) {
            $cambios[] = $this->cambio($item->fila, $item->codigo, 'designacion', $actual->designacion, $item->designacion);
        }

        if ($item->tipo !== $actual->tipo) {
            $cambios[] = $this->cambio($item->fila, $item->codigo, 'tipo', $actual->tipo->value, $item->tipo->value);
        }

        if ($item->tipo === TipoItem::Partida && $item->unidad !== $actual->unidad) {
            $cambios[] = $this->cambio($item->fila, $item->codigo, 'unidad', (string) $actual->unidad, (string) $item->unidad);
        }

        return $cambios;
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

    private function difiere(Item $actual, ItemParseado $item): bool
    {
        return $this->plano($actual->designacion) !== $this->plano($item->designacion);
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

    private function cambio(int $fila, string $codigo, string $campo, string $anterior, string $nuevo): array
    {
        return compact('fila', 'codigo', 'campo', 'anterior', 'nuevo');
    }
}
