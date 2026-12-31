<?php

namespace App\Presupuestos;

use App\Enums\EstadoPresupuesto;
use App\Enums\ModoPresupuesto;
use App\Models\Preciario;
use App\Models\Presupuesto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GestorPresupuestos
{
    /**
     * Con preciario queda atado a la versión vigente de este momento; sin
     * preciario es un presupuesto cargado a mano.
     */
    public function crear(User $usuario, ?Preciario $preciario, array $datos): Presupuesto
    {
        return DB::transaction(function () use ($usuario, $preciario, $datos) {
            $version = $preciario?->versionVigente()->first();

            if ($preciario && (! $preciario->activo || ! $version)) {
                throw ValidationException::withMessages([
                    'preciario_id' => 'Ese preciario no tiene una versión vigente.',
                ]);
            }

            $presupuesto = new Presupuesto($datos);
            $presupuesto->forceFill([
                'user_id' => $usuario->id,
                'numero' => $this->siguienteNumero($usuario->id),
                'modo' => $preciario ? ModoPresupuesto::Preciario : ModoPresupuesto::Manual,
                'preciario_id' => $preciario?->id,
                'preciario_version_id' => $version?->id,
                'subtotal' => '0.00',
                'total_obra' => '0.00',
                'honorarios_importe' => '0.00',
                'total' => '0.00',
            ])->save();

            return $presupuesto;
        });
    }

    /** Copia encabezado e ítems tal cual: mismos precios y misma versión. */
    public function duplicar(Presupuesto $original): Presupuesto
    {
        return DB::transaction(function () use ($original) {
            $copia = $original->replicate();
            $copia->forceFill([
                'numero' => $this->siguienteNumero($original->user_id),
                'escuela' => Str::limit("Copia de {$original->escuela}", 255, ''),
                'duplicado_de_id' => $original->id,
                'estado' => EstadoPresupuesto::Borrador,
                'aprobado_at' => null,
                'emisor_empresa' => null,
                'emisor_nombre' => null,
                'emisor_color' => null,
            ])->save();

            foreach ($original->items()->get() as $item) {
                $nuevo = $item->replicate();
                $nuevo->presupuesto_id = $copia->id;
                $nuevo->save();
            }

            return $copia;
        });
    }

    /** Correlativo por usuario, contando los borrados. */
    private function siguienteNumero(int $usuarioId): int
    {
        // Bloquear al usuario evita que dos altas simultáneas tomen el mismo número.
        User::whereKey($usuarioId)->lockForUpdate()->firstOrFail();

        return (int) Presupuesto::withTrashed()->where('user_id', $usuarioId)->max('numero') + 1;
    }
}
