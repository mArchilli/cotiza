<?php

namespace App\Console\Commands;

use App\Enums\EstadoImportacion;
use App\Models\Importacion;
use Illuminate\Console\Command;

class LimpiarImportaciones extends Command
{
    private const DIAS = 7;

    protected $signature = 'cotiza:limpiar-importaciones';

    protected $description = 'Borra las cargas pendientes o descartadas sin movimiento hace más de 7 días';

    public function handle(): int
    {
        $viejas = Importacion::query()
            ->whereIn('estado', [EstadoImportacion::Pendiente, EstadoImportacion::Descartada])
            ->where('updated_at', '<', now()->subDays(self::DIAS))
            ->get();

        foreach ($viejas as $importacion) {
            $importacion->borrarArchivo();
            $importacion->delete();
        }

        $this->info("Importaciones borradas: {$viejas->count()}.");

        return self::SUCCESS;
    }
}
