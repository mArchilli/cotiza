<?php

namespace App\Presupuestos;

use App\Enums\ModoPrecio;
use App\Enums\TipoHonorarios;
use App\Exportacion\ColorDocumento;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use App\Support\NumeroEnLetras;

/**
 * El presupuesto tal como se entrega: precios finales, con el ajuste ya repartido
 * en cada ítem. Lo usan la vista en pantalla, el PDF y el Excel.
 */
class DocumentoPresupuesto
{
    public function __construct(private FichaPresupuesto $ficha) {}

    /** @return array<string, mixed> */
    public function armar(Presupuesto $presupuesto): array
    {
        $presupuesto->loadMissing('usuario', 'preciario', 'version');
        $items = $this->ficha->enOrden($presupuesto->items()->with('rubro')->get());
        $manual = $presupuesto->esManual();

        // A mano no hay rubros: una lista numerada.
        $rubros = $manual ? [] : $items
            ->groupBy(fn (PresupuestoItem $item) => $item->rubro_id ?? 0)
            ->map(fn ($grupo) => [
                'id' => $grupo->first()->rubro_id ?? 0,
                'numero' => $grupo->first()->rubro?->numero,
                'nombre' => $grupo->first()->rubro?->nombre ?? 'Otros',
                'subtotal' => $grupo->reduce(fn (string $suma, PresupuestoItem $i) => bcadd($suma, $i->importe_final, 2), '0.00'),
                'items' => $grupo->map($this->fila(...))->values()->all(),
            ])
            ->values()
            ->all();

        $lista = $manual
            ? $items->map(fn (PresupuestoItem $item, int $i) => ['numero' => $i + 1] + $this->fila($item))->all()
            : [];

        $incidencias = self::incidencias(array_column($rubros, 'subtotal'), $presupuesto->total_obra);
        $emisor = $presupuesto->emisor();

        return [
            'etiqueta' => $presupuesto->etiqueta(),
            // Quien lo emite: la empresa y, debajo, la persona. Sin empresa, la persona sola.
            'emisor' => $emisor['empresa'] ?: $emisor['nombre'],
            'emisorPersona' => $emisor['empresa'] ? $emisor['nombre'] : null,
            'colores' => ColorDocumento::para($emisor['color']),
            'escuela' => $presupuesto->escuela,
            'localidad' => $presupuesto->localidad,
            'direccion' => $presupuesto->direccion_establecimiento,
            'plazoObra' => $presupuesto->plazo_obra,
            'fecha' => $presupuesto->fecha->toDateString(),
            'manual' => $manual,
            'preciario' => $presupuesto->preciario?->nombre,
            'mesBase' => $presupuesto->version?->mes_base->toDateString(),
            'items' => $lista,
            'rubros' => array_map(fn (array $rubro, string $incidencia) => [...$rubro, 'incidencia' => $incidencia], $rubros, $incidencias),
            'totalObra' => $presupuesto->total_obra,
            'honorarios' => $this->honorarios($presupuesto),
            'total' => $presupuesto->total,
            'totalEnLetras' => NumeroEnLetras::pesos($presupuesto->total),
        ];
    }

    /**
     * La línea de honorarios, o null si no hay nada que sumar.
     *
     * @return array{porcentaje: ?string, importe: string}|null
     */
    private function honorarios(Presupuesto $presupuesto): ?array
    {
        if (bccomp($presupuesto->honorarios_importe, '0', 2) <= 0) {
            return null;
        }

        return [
            'porcentaje' => $presupuesto->honorarios_tipo === TipoHonorarios::Porcentaje ? $presupuesto->honorarios_valor : null,
            'importe' => $presupuesto->honorarios_importe,
        ];
    }

    /**
     * Porcentaje de cada subtotal sobre el total, con 2 decimales y sumando 100
     * exacto: los centésimos que sobran van a los que más perdieron al truncar.
     *
     * @param  list<string>  $subtotales  que suman $total
     * @return list<string>
     */
    public static function incidencias(array $subtotales, string $total): array
    {
        if (bccomp($total, '0', 2) === 0) {
            return array_fill(0, count($subtotales), '0.00');
        }

        $partes = [];
        $restos = [];

        foreach ($subtotales as $i => $subtotal) {
            // En centésimos de punto porcentual: 100 % = 10000.
            $exacto = bcdiv(bcmul($subtotal, '10000', 2), $total, 8);
            $partes[$i] = (int) $exacto;
            $restos[$i] = bcsub($exacto, (string) $partes[$i], 8);
        }

        $faltan = 10000 - array_sum($partes);
        uasort($restos, fn (string $a, string $b) => bccomp($b, $a, 8));

        foreach (array_slice(array_keys($restos), 0, $faltan) as $i) {
            $partes[$i]++;
        }

        return array_map(fn (int $parte) => bcdiv((string) $parte, '100', 2), $partes);
    }

    private function fila(PresupuestoItem $item): array
    {
        $tieneCantidad = $item->cantidad !== null && bccomp($item->cantidad, '0', 4) > 0;
        $sinAjuste = bccomp($item->importe_final, $item->importe_base, 2) === 0;

        // Sin ajuste se muestra el unitario tal cual; con ajuste, el que sale del importe final.
        $unitario = match (true) {
            $sinAjuste && $item->modo_precio !== ModoPrecio::TotalManual => $item->precioUnitario(),
            $tieneCantidad => FichaPresupuesto::porUnidad($item->importe_final, $item->cantidad),
            default => null,
        };

        return [
            'id' => $item->id,
            'codigo' => $item->codigo,
            'designacion' => $item->designacion,
            'unidad' => $item->unidad,
            'cantidad' => $item->cantidad,
            'precioUnitario' => $unitario,
            'importe' => $item->importe_final,
        ];
    }
}
