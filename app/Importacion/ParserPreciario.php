<?php

namespace App\Importacion;

use App\Enums\TipoItem;
use App\Support\NormalizadorUnidad;
use Illuminate\Support\Str;

/** Convierte las filas de una planilla en rubros e ítems. No toca la base. */
class ParserPreciario
{
    private const MESES = [
        'enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4, 'mayo' => 5, 'junio' => 6, 'julio' => 7,
        'agosto' => 8, 'septiembre' => 9, 'setiembre' => 9, 'octubre' => 10, 'noviembre' => 11, 'diciembre' => 12,
    ];

    /** Textos de la columna RUBRO que marcan el final del cómputo (después viene el resumen). */
    private const FIN = '/^(costo|total|presupuesto general|presupuesto total|planilla resumen|son pesos|plazo de ejecucion|rubro)\b/';

    private bool $puntoDeMiles;

    /** @var array{rubro: int, item: int, designacion: int, unidad: int, precio: int} */
    private array $columnas;

    /** @var array<int, RubroParseado> */
    private array $rubros;

    /** @var list<ItemParseado> */
    private array $items;

    /** @var list<Aviso> */
    private array $avisos;

    private ?int $rubroActual;

    private ?string $itemActual;

    private ?string $subgrupo;

    public function parsear(Planilla $planilla): ResultadoParseo
    {
        $this->puntoDeMiles = $planilla->puntoDeMiles;
        [$this->rubros, $this->items, $this->avisos] = [[], [], []];
        $this->rubroActual = $this->itemActual = $this->subgrupo = null;

        [$filaEncabezado, $ultimaFilaEncabezado] = $this->ubicarColumnas($planilla);

        foreach ($planilla->filas as $numero => $celdas) {
            if ($numero <= $ultimaFilaEncabezado) {
                continue;
            }

            if (preg_match(self::FIN, $this->plano($this->texto($celdas, 'rubro')))) {
                break;
            }

            $this->fila($numero, $celdas);
        }

        $this->avisarRepetidos();

        return new ResultadoParseo($this->mesBase($planilla, $filaEncabezado), $this->rubros, $this->items, $this->avisos);
    }

    /** @return array{int, int} primera y última fila del encabezado */
    private function ubicarColumnas(Planilla $planilla): array
    {
        foreach ($planilla->filas as $numero => $celdas) {
            $titulos = $this->titulos($celdas);
            $rubro = array_search('rubro', $titulos, true);
            $item = array_search('item', $titulos, true);
            $designacion = $this->columnaQueEmpieza($titulos, 'designacion');

            if ($rubro === false || $item === false || $designacion === null) {
                continue;
            }

            // En los archivos reales "Unid." y "Precio Unitario" están una fila más abajo.
            $unidad = $precio = null;
            $ultima = $numero;

            for ($fila = $numero; $fila <= $numero + 2; $fila++) {
                $titulos = $this->titulos($planilla->filas[$fila] ?? []);

                if ($unidad === null && ($columna = $this->columnaQueEmpieza($titulos, 'unid')) !== null) {
                    [$unidad, $ultima] = [$columna, max($ultima, $fila)];
                }

                if ($precio === null && ($columna = $this->columnaQueEmpieza($titulos, 'precio unit')) !== null) {
                    [$precio, $ultima] = [$columna, max($ultima, $fila)];
                }
            }

            if ($unidad === null || $precio === null) {
                throw new ErrorImportacion("En el encabezado (fila {$numero}) faltan las columnas \"Unid.\" o \"Precio Unitario\".");
            }

            $this->columnas = compact('rubro', 'item', 'designacion', 'unidad', 'precio');

            return [$numero, $ultima];
        }

        throw new ErrorImportacion('No se encontró la fila de encabezados (RUBRO, ITEM, DESIGNACION).');
    }

    private function mesBase(Planilla $planilla, int $filaEncabezado): ?string
    {
        foreach ($planilla->filas as $numero => $celdas) {
            if ($numero >= $filaEncabezado) {
                break;
            }

            $linea = $this->plano(implode(' ', array_filter($celdas, 'is_string')));

            if (preg_match('/mes base\s*:?\s*([a-z]+)\s*(?:de\s+|del\s+)?(\d{4})/', $linea, $partes)
                && isset(self::MESES[$partes[1]])) {
                return sprintf('%04d-%02d-01', $partes[2], self::MESES[$partes[1]]);
            }
        }

        return null;
    }

    private function fila(int $numero, array $celdas): void
    {
        $rubro = $this->texto($celdas, 'rubro');
        $item = $this->texto($celdas, 'item');
        $designacion = $this->texto($celdas, 'designacion');
        $unidad = NormalizadorUnidad::normalizar($this->texto($celdas, 'unidad'));
        $precio = $celdas[$this->columnas['precio']] ?? null;

        foreach (['rubro', 'item', 'designacion', 'unidad'] as $columna) {
            $valor = $celdas[$this->columnas[$columna]] ?? null;

            if ($valor instanceof ErrorCelda) {
                $this->avisar(TipoAviso::ErrorCelda, $numero, "Columna {$columna}: {$valor->motivo}.");
            }
        }

        if (preg_match('/^\d+$/', $rubro)) {
            $this->rubro($numero, (int) $rubro, $designacion);
        } elseif (preg_match('/^\d+\.\d+$/', $rubro)) {
            $this->item($numero, $rubro, $item, $designacion, $unidad, $precio);
        } elseif ($rubro !== '') {
            $this->avisar(TipoAviso::NoInterpretada, $numero, "La columna RUBRO dice \"{$rubro}\".");
        } elseif ($item !== '') {
            $this->subitem($numero, $item, $designacion, $unidad, $precio);
        } elseif ($designacion !== '' && $unidad === null && $precio === null) {
            $this->subgrupo = $designacion;
        } elseif ($designacion !== '' || $unidad !== null) {
            $this->avisar(TipoAviso::NoInterpretada, $numero, "Sin código: \"{$designacion}\".");
        }
        // Lo demás son filas vacías o de totales.
    }

    private function rubro(int $numero, int $rubro, string $nombre): void
    {
        $this->rubroActual = $rubro;
        $this->itemActual = $this->subgrupo = null;

        if ($nombre === '' || isset($this->rubros[$rubro])) {
            $this->avisar(TipoAviso::NoInterpretada, $numero, $nombre === ''
                ? "El rubro {$rubro} no tiene nombre."
                : "El rubro {$rubro} está repetido.");

            return;
        }

        $this->rubros[$rubro] = new RubroParseado($rubro, $nombre, count($this->rubros) + 1, $numero);
    }

    /** Fila con "x.y" en la columna RUBRO. */
    private function item(int $numero, string $codigo, string $subitem, string $designacion, ?string $unidad, mixed $precio): void
    {
        $this->itemActual = $codigo;
        $this->subgrupo = null;

        // "1.4 / 1": la fila es la partida 1.4.1 y 1.4 no tiene título propio.
        if ($subitem !== '') {
            $this->agregar($numero, "{$codigo}.{$subitem}", TipoItem::Partida, $designacion, $unidad, $precio);

            return;
        }

        $tipo = $precio === null && $unidad === null ? TipoItem::Titulo : TipoItem::Partida;

        $this->agregar($numero, $codigo, $tipo, $designacion, $unidad, $precio);
    }

    /** Fila sin RUBRO y con número en ITEM. */
    private function subitem(int $numero, string $subitem, string $designacion, ?string $unidad, mixed $precio): void
    {
        if ($this->rubroActual === null || ! preg_match('/^\d+(\.\d+)*$/', $subitem)) {
            $this->avisar(TipoAviso::NoInterpretada, $numero, "La columna ITEM dice \"{$subitem}\": \"{$designacion}\".");

            return;
        }

        $base = $this->itemActual ?? (string) $this->rubroActual;

        $this->agregar($numero, "{$base}.{$subitem}", TipoItem::Partida, $designacion, $unidad, $precio);
    }

    private function agregar(int $numero, string $codigo, TipoItem $tipo, string $designacion, ?string $unidad, mixed $precio): void
    {
        $rubro = (int) Str::before($codigo, '.');

        if (! isset($this->rubros[$rubro]) || $designacion === '') {
            $this->avisar(TipoAviso::NoInterpretada, $numero, $designacion === ''
                ? "El ítem {$codigo} no tiene designación."
                : "El ítem {$codigo} no pertenece a ningún rubro declarado.");

            return;
        }

        if ($rubro !== $this->rubroActual) {
            $this->avisar(TipoAviso::NoInterpretada, $numero, "El ítem {$codigo} está dentro del rubro {$this->rubroActual}; se importa en el rubro {$rubro}.");
        }

        $importe = null;

        if ($tipo === TipoItem::Partida) {
            $importe = $this->precio($numero, $codigo, $precio);

            if ($unidad !== null && ! in_array($unidad, NormalizadorUnidad::CONOCIDAS, true)) {
                $this->avisar(TipoAviso::UnidadDesconocida, $numero, "{$codigo}: \"{$unidad}\".");
            }
        }

        $this->items[] = new ItemParseado(
            $codigo, $rubro, $tipo, $designacion,
            $tipo === TipoItem::Partida ? $unidad : null,
            $this->subgrupo, $importe, count($this->items) + 1, $numero,
        );
    }

    private function precio(int $numero, string $codigo, mixed $precio): ?string
    {
        if ($precio instanceof ErrorCelda) {
            $this->avisar(TipoAviso::ErrorCelda, $numero, "{$codigo}: precio con {$precio->motivo}.");

            return null;
        }

        if ($precio === null || (is_string($precio) && trim($precio) === '')) {
            $this->avisar(TipoAviso::SinPrecio, $numero, "{$codigo} no tiene precio.");

            return null;
        }

        $decimal = Decimal::desde($precio, $this->puntoDeMiles);

        if ($decimal === null || str_starts_with($decimal, '-')) {
            $this->avisar(TipoAviso::ErrorCelda, $numero, "{$codigo}: \"{$precio}\" no es un precio válido.");

            return null;
        }

        $decimal = Decimal::redondear($decimal);

        if (bccomp($decimal, '0', 4) === 0) {
            $this->avisar(TipoAviso::PrecioCero, $numero, "{$codigo} tiene precio 0.");
        }

        return $decimal;
    }

    private function avisarRepetidos(): void
    {
        collect($this->items)
            ->groupBy('codigo')
            ->filter(fn ($grupo) => $grupo->count() > 1)
            ->each(function ($grupo, $codigo) {
                $filas = $grupo->pluck('fila')->all();
                $this->avisos[] = new Aviso(TipoAviso::CodigoRepetido, $filas, "{$codigo} aparece en las filas ".implode(', ', $filas).'.');
            });
    }

    private function avisar(TipoAviso $tipo, int $fila, string $mensaje): void
    {
        $this->avisos[] = new Aviso($tipo, [$fila], $mensaje);
    }

    /** Texto de una columna, recortado. Los números pasan a su forma más corta. */
    private function texto(array $celdas, string $columna): string
    {
        $valor = $celdas[$this->columnas[$columna]] ?? '';

        return match (true) {
            $valor instanceof ErrorCelda => '',
            is_float($valor) => (string) Decimal::desde($valor),
            default => trim(preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', (string) $valor)),
        };
    }

    /** Minúsculas, sin tildes y con espacios simples, para comparar títulos. */
    private function plano(string $texto): string
    {
        return trim(preg_replace('/\s+/', ' ', strtolower(Str::ascii($texto))));
    }

    /** @return array<int, string> */
    private function titulos(array $celdas): array
    {
        return array_map(fn ($celda) => is_string($celda) ? $this->plano($celda) : '', $celdas);
    }

    private function columnaQueEmpieza(array $titulos, string $comienzo): ?int
    {
        foreach ($titulos as $columna => $titulo) {
            if (str_starts_with($titulo, $comienzo)) {
                return $columna;
            }
        }

        return null;
    }
}
