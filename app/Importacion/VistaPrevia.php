<?php

namespace App\Importacion;

use App\Enums\TipoItem;
use App\Models\Preciario;

/** Lo que muestra la pantalla de vista previa. Se calcula cada vez: no se guarda. */
class VistaPrevia
{
    public function __construct(
        private LectorPlanilla $lector,
        private ParserPreciario $parser,
        private ComparadorPreciario $comparador,
    ) {}

    public function leer(string $archivo, ?string $hoja): ResultadoParseo
    {
        return $this->parser->parsear($this->lector->leer($archivo, $hoja));
    }

    public function armar(ResultadoParseo $parseo, Preciario $preciario, ?string $mesBase, Decisiones $decisiones): array
    {
        $comparacion = $this->comparador->comparar($parseo, $preciario, $decisiones);
        $version = $comparacion->versionVigente;
        $finales = collect($comparacion->items);
        $porCodigo = $finales->keyBy('codigo');
        $partidas = $finales->where('tipo', TipoItem::Partida);

        $sinDecidir = count($comparacion->conflictosSinResolver());
        $repetidos = count($comparacion->repetidos);
        $preciosCero = $partidas->filter(fn (ItemParseado $i) => $i->precio !== null && bccomp($i->precio, '0', 4) === 0);

        $cambiosDeItems = collect($comparacion->cambios)->where('campo', '!=', 'rubro');

        return [
            'resumen' => [
                'rubros' => count($parseo->rubros),
                'titulos' => count($parseo->itemsDeTipo(TipoItem::Titulo)),
                'partidas' => count($parseo->itemsDeTipo(TipoItem::Partida)),
                'mesBase' => $mesBase ?? $parseo->mesBase,
                'unidades' => $parseo->unidades(),
                'versionVigente' => $version ? [
                    'mesBase' => $version->mes_base->toDateString(),
                    'confirmadaAt' => $version->confirmada_at?->toIso8601String(),
                ] : null,
            ],
            'conflictos' => $comparacion->conflictos,
            'repetidos' => $comparacion->gruposRepetidos,
            // Choques que todavía no tienen solución, para señalarlos.
            'codigosSinResolver' => array_map(strval(...), array_keys($comparacion->repetidos)),
            'preciosCero' => $preciosCero->map(fn (ItemParseado $i) => [
                'fila' => $i->fila,
                'codigo' => $i->codigo,
                'designacion' => $i->designacion,
                'unidad' => $i->unidad,
            ])->values()->all(),
            'errores' => $this->avisos($parseo, TipoAviso::ErrorCelda, TipoAviso::SinPrecio),
            'otrosAvisos' => $this->avisos($parseo, TipoAviso::NoInterpretada, TipoAviso::UnidadDesconocida),
            // De mayor a menor variación; los que no tienen porcentaje (antes 0) van primero.
            'cambiosPrecio' => collect($comparacion->cambiosPrecio)
                ->map(fn (array $c) => $c + ['designacion' => $porCodigo[$c['codigo']]->designacion])
                ->sortByDesc(fn (array $c) => $c['porcentaje'] === null ? PHP_INT_MAX : abs((float) $c['porcentaje']))
                ->values()->all(),
            'cambios' => $cambiosDeItems->groupBy('fila')->map(fn ($grupo, $fila) => [
                'fila' => $fila,
                'codigo' => $grupo->first()['codigo'],
                'campos' => $grupo->map(fn (array $c) => ['campo' => $c['campo'], 'anterior' => $c['anterior'], 'nuevo' => $c['nuevo']])->values()->all(),
            ])->values()->all(),
            'cambiosRubros' => collect($comparacion->cambios)->where('campo', 'rubro')->map(fn (array $c) => [
                'numero' => (int) $c['codigo'],
                'anterior' => $c['anterior'],
                'nuevo' => $c['nuevo'],
            ])->values()->all(),
            'itemsNuevos' => array_map(fn (ItemParseado $i) => [
                'fila' => $i->fila,
                'codigo' => $i->codigo,
                'designacion' => $i->designacion,
                'esTitulo' => $i->tipo === TipoItem::Titulo,
                'unidad' => $i->unidad,
                'precio' => $i->precio,
            ], $comparacion->itemsNuevos),
            'faltantes' => $comparacion->faltantes,
            'confirmacion' => [
                'partidas' => $partidas->count(),
                'preciosCero' => $preciosCero->count(),
                'textos' => count($comparacion->actualizar) + count($comparacion->actualizarRubros),
            ],
            'motivo' => $this->motivo($sinDecidir, $repetidos, $mesBase ?? $parseo->mesBase, $finales->isEmpty()),
        ];
    }

    private function avisos(ResultadoParseo $parseo, TipoAviso ...$tipos): array
    {
        return collect($parseo->avisos)
            ->filter(fn (Aviso $aviso) => in_array($aviso->tipo, $tipos, true))
            ->map(fn (Aviso $aviso) => ['tipo' => $aviso->tipo->value, 'filas' => $aviso->filas, 'mensaje' => $aviso->mensaje])
            ->values()->all();
    }

    /** Por qué no se puede confirmar todavía; null si se puede. */
    private function motivo(int $conflictos, int $repetidos, ?string $mesBase, bool $sinItems): ?string
    {
        $pendientes = array_filter([
            $conflictos ? ($conflictos === 1 ? '1 conflicto' : "{$conflictos} conflictos") : null,
            $repetidos ? ($repetidos === 1 ? '1 código repetido' : "{$repetidos} códigos repetidos") : null,
        ]);

        return match (true) {
            $pendientes !== [] => 'Falta decidir '.implode(' y ', $pendientes).'.',
            $mesBase === null => 'Falta indicar el mes base.',
            $sinItems => 'El archivo no tiene ítems para cargar.',
            default => null,
        };
    }
}
