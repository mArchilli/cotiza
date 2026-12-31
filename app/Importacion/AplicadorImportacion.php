<?php

namespace App\Importacion;

use App\Models\Item;
use App\Models\ItemPrecio;
use App\Models\Preciario;
use App\Models\PreciarioVersion;
use App\Models\Rubro;
use Illuminate\Support\Facades\DB;

/**
 * Guarda una importación: todo o nada. Usa los modelos (no insert/upsert) para
 * que se calcule clave_orden y se normalice la unidad.
 */
class AplicadorImportacion
{
    public function __construct(private ComparadorPreciario $comparador) {}

    public function aplicar(ResultadoParseo $parseo, Preciario $preciario, OpcionesImportacion $opciones): ResultadoImportacion
    {
        return DB::transaction(function () use ($parseo, $preciario, $opciones) {
            $decisiones = $opciones->decisiones
                ?? $this->comparador->decisionesPorAtajo($parseo, $preciario, $opciones->aplicarSugerencias, $opciones->actualizarCatalogo);
            $comparacion = $this->comparador->comparar($parseo, $preciario, $decisiones);
            $mesBase = $opciones->mesBase ?? $parseo->mesBase;

            $bloqueos = $comparacion->bloqueos();

            if ($mesBase === null) {
                $bloqueos[] = 'No se encontró el mes base en el archivo: indicalo con --mes-base=AAAA-MM.';
            }

            if ($comparacion->items === []) {
                $bloqueos[] = 'El archivo no tiene ítems para importar.';
            }

            if ($bloqueos !== []) {
                return new ResultadoImportacion($comparacion, $bloqueos);
            }

            $version = PreciarioVersion::create([
                'preciario_id' => $preciario->id,
                'mes_base' => $mesBase,
                'nombre_archivo' => $opciones->nombreArchivo,
                'cargada_por' => $opciones->usuarioId,
            ]);

            $this->guardar($parseo, $comparacion, $version);

            if ($opciones->vigente) {
                $version->marcarVigente();
            }

            return new ResultadoImportacion($comparacion, [], $version);
        });
    }

    private function guardar(ResultadoParseo $parseo, Comparacion $comparacion, PreciarioVersion $version): void
    {
        $rubros = Rubro::query()->get()->keyBy('numero');

        foreach ($parseo->rubros as $rubro) {
            if (! $rubros->has($rubro->numero)) {
                $rubros[$rubro->numero] = Rubro::create([
                    'numero' => $rubro->numero,
                    'nombre' => $rubro->nombre,
                    'orden' => $rubro->orden,
                ]);
            } elseif (isset($comparacion->actualizarRubros[$rubro->numero])) {
                $rubros[$rubro->numero]->update(['nombre' => $rubro->nombre]);
            }
        }

        $items = Item::query()->get()->keyBy('codigo');

        foreach ($comparacion->items as $parseado) {
            $item = $items->get($parseado->codigo);
            $datos = [
                'tipo' => $parseado->tipo,
                'designacion' => $parseado->designacion,
                'unidad' => $parseado->unidad,
            ];

            if (! $item) {
                $item = Item::create($datos + [
                    'rubro_id' => $rubros[$parseado->rubro]->id,
                    'codigo' => $parseado->codigo,
                    'subgrupo' => $parseado->subgrupo,
                    'orden' => $parseado->orden,
                ]);
            } elseif (isset($comparacion->actualizar[$parseado->fila])) {
                $item->update($datos);
            }

            if ($parseado->precio !== null) {
                ItemPrecio::create([
                    'preciario_version_id' => $version->id,
                    'item_id' => $item->id,
                    'precio_unitario' => $parseado->precio,
                ]);
            }
        }
    }
}
