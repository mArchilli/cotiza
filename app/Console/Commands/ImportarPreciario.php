<?php

namespace App\Console\Commands;

use App\Enums\TipoItem;
use App\Importacion\AplicadorImportacion;
use App\Importacion\Comparacion;
use App\Importacion\ComparadorPreciario;
use App\Importacion\Conflicto;
use App\Importacion\ErrorImportacion;
use App\Importacion\ItemParseado;
use App\Importacion\LectorPlanilla;
use App\Importacion\OpcionesImportacion;
use App\Importacion\ParserPreciario;
use App\Importacion\ResultadoParseo;
use App\Importacion\RubroParseado;
use App\Importacion\TipoAviso;
use App\Models\Preciario;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ImportarPreciario extends Command
{
    private const MAXIMO = 20;

    protected $signature = 'cotiza:importar-preciario
        {preciario : Slug del preciario (obra, fondo-compensador)}
        {archivo : Ruta del .xlsx o .csv}
        {--hoja= : Hoja del Excel (por defecto, la de config/cotiza.php)}
        {--mes-base= : AAAA-MM, si el archivo no lo dice o hay que corregirlo}
        {--vista-previa : Muestra qué pasaría, sin escribir nada}
        {--vigente : Deja la versión nueva como vigente}
        {--actualizar-catalogo : Aplica los cambios de designación y unidad en ítems existentes}
        {--aplicar-sugerencias : Usa el código sugerido en los conflictos}
        {--usuario= : Correo de quien carga}';

    protected $description = 'Importa un preciario desde un Excel o CSV';

    public function handle(
        LectorPlanilla $lector,
        ParserPreciario $parser,
        ComparadorPreciario $comparador,
        AplicadorImportacion $aplicador,
    ): int {
        $inicio = microtime(true);

        try {
            $preciario = Preciario::where('slug', $this->argument('preciario'))->first()
                ?? throw new ErrorImportacion('No existe ese preciario. Disponibles: '.Preciario::orderBy('orden')->pluck('slug')->implode(', ').'.');
            $mesBase = $this->mesBase();
            $usuarioId = $this->usuarioId();

            $archivo = $this->argument('archivo');
            $hoja = $this->option('hoja') ?? config("cotiza.hojas.{$preciario->slug}");
            $parseo = $parser->parsear($lector->leer($archivo, $hoja));
        } catch (ErrorImportacion $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        $opciones = new OpcionesImportacion(
            vigente: $this->option('vigente'),
            actualizarCatalogo: $this->option('actualizar-catalogo'),
            aplicarSugerencias: $this->option('aplicar-sugerencias'),
            mesBase: $mesBase,
            nombreArchivo: basename($archivo),
            usuarioId: $usuarioId,
        );

        if ($this->option('vista-previa')) {
            $decisiones = $comparador->decisionesPorAtajo($parseo, $preciario, $opciones->aplicarSugerencias, $opciones->actualizarCatalogo);
            $comparacion = $comparador->comparar($parseo, $preciario, $decisiones);

            $this->resumen($preciario, $parseo, $mesBase);
            $this->comparacion($comparacion);
            $this->bloqueos($comparacion->bloqueos());
            $this->info(sprintf('Vista previa: no se escribió nada (%.1f s).', microtime(true) - $inicio));

            return self::SUCCESS;
        }

        $resultado = $aplicador->aplicar($parseo, $preciario, $opciones);

        $this->resumen($preciario, $parseo, $mesBase);
        $this->comparacion($resultado->comparacion);

        if (! $resultado->aplicada()) {
            $this->bloqueos($resultado->bloqueos);
            $this->error('No se importó nada.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Importada la versión %d de %s (%s), %d precios, en %.1f s.',
            $resultado->version->id,
            $preciario->nombre,
            $resultado->version->estado->value,
            $resultado->version->precios()->count(),
            microtime(true) - $inicio,
        ));

        return self::SUCCESS;
    }

    private function mesBase(): ?string
    {
        $mes = $this->option('mes-base');

        if ($mes === null) {
            return null;
        }

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
            throw new ErrorImportacion('--mes-base tiene que ser AAAA-MM, por ejemplo 2026-09.');
        }

        return "{$mes}-01";
    }

    private function usuarioId(): ?int
    {
        $correo = $this->option('usuario');

        if ($correo === null) {
            return null;
        }

        return User::where('email', Str::lower($correo))->value('id')
            ?? throw new ErrorImportacion("No hay ningún usuario con el correo {$correo}.");
    }

    private function resumen(Preciario $preciario, ResultadoParseo $parseo, ?string $mesBase): void
    {
        $this->newLine();
        $this->line("<info>Preciario:</info> {$preciario->nombre}");
        $this->line('<info>Mes base:</info> '.substr($mesBase ?? $parseo->mesBase ?? 'no encontrado', 0, 7));
        $this->line(sprintf(
            '<info>Rubros:</info> %d   <info>Títulos:</info> %d   <info>Partidas:</info> %d',
            count($parseo->rubros),
            count($parseo->itemsDeTipo(TipoItem::Titulo)),
            count($parseo->itemsDeTipo(TipoItem::Partida)),
        ));
        $this->line('<info>Unidades:</info> '.implode(', ', $parseo->unidades()));

        foreach (TipoAviso::cases() as $tipo) {
            $this->lista("Aviso: {$tipo->value}", ['Filas', 'Detalle'], array_map(
                fn ($aviso) => [implode(', ', $aviso->filas), Str::limit($aviso->mensaje, 100)],
                $parseo->avisosDeTipo($tipo),
            ));
        }
    }

    private function comparacion(Comparacion $comparacion): void
    {
        $this->newLine();
        $this->line($comparacion->versionVigente
            ? "Comparado con el catálogo y la versión vigente (mes base {$comparacion->versionVigente->mes_base->format('Y-m')})."
            : 'Comparado con el catálogo. Este preciario todavía no tiene versión vigente.');

        $this->lista('Rubros nuevos', ['Número', 'Nombre'], array_map(
            fn (RubroParseado $rubro) => [$rubro->numero, Str::limit($rubro->nombre, 80)],
            $comparacion->rubrosNuevos,
        ));
        $this->lista('Ítems nuevos', ['Código', 'Designación', 'Precio'], array_map(
            fn (ItemParseado $item) => [$item->codigo, Str::limit($item->designacion, 70), $item->precio ?? '—'],
            $comparacion->itemsNuevos,
        ));
        $this->lista('Ítems del catálogo que no vienen', ['Código', 'Designación'], array_map(
            fn (array $item) => [$item['codigo'], Str::limit($item['designacion'], 80)],
            $comparacion->faltantes,
        ));
        $this->lista('Precios que cambian', ['Código', 'Anterior', 'Nuevo', '%'], array_map(
            fn (array $c) => [$c['codigo'], $c['anterior'], $c['nuevo'], $c['porcentaje'] ?? '—'],
            $comparacion->cambiosPrecio,
        ));
        $this->lista('Otros cambios', ['Código', 'Campo', 'Anterior', 'Nuevo'], array_map(
            fn (array $c) => [$c['codigo'], $c['campo'], Str::limit($c['anterior'], 40), Str::limit($c['nuevo'], 40)],
            $comparacion->cambios,
        ));
        $this->lista('Conflictos', ['Fila', 'Código', 'En el catálogo', 'En el archivo', 'Sugerido', 'Resuelto'], array_map(
            fn (Conflicto $c) => [
                $c->fila, $c->codigo, Str::limit($c->designacionCatalogo, 35), Str::limit($c->designacionArchivo, 35),
                $c->sugerido ?? '—', $c->resuelto ? 'sí' : 'no',
            ],
            $comparacion->conflictos,
        ));
    }

    /** Tabla corta: las primeras filas y el total. */
    private function lista(string $titulo, array $columnas, array $filas): void
    {
        if ($filas === []) {
            return;
        }

        $this->newLine();
        $total = count($filas);
        $this->line("<comment>{$titulo} ({$total})</comment>");
        $this->table($columnas, array_slice($filas, 0, self::MAXIMO));

        if ($total > self::MAXIMO) {
            $this->line('… y '.($total - self::MAXIMO).' más.');
        }
    }

    /** @param  list<string>  $bloqueos */
    private function bloqueos(array $bloqueos): void
    {
        if ($bloqueos === []) {
            return;
        }

        $this->newLine();
        $this->warn('Así no se puede importar:');

        foreach (array_slice($bloqueos, 0, self::MAXIMO) as $bloqueo) {
            $this->line("  - {$bloqueo}");
        }

        if (count($bloqueos) > self::MAXIMO) {
            $this->line('  … y '.(count($bloqueos) - self::MAXIMO).' más.');
        }
    }
}
