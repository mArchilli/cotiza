<?php

namespace App\Presupuestos;

use App\Enums\EstadoPresupuesto;
use App\Models\Presupuesto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AprobacionPresupuesto
{
    /** @param  string  $totalVisto  el que la persona confirmó */
    public function aprobar(Presupuesto $presupuesto, string $totalVisto): void
    {
        DB::transaction(function () use ($presupuesto, $totalVisto) {
            $actual = Presupuesto::whereKey($presupuesto->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $actual);

            if (! $actual->items()->exists()) {
                throw ValidationException::withMessages(['aprobar' => 'Agregá al menos un ítem antes de aprobar.']);
            }

            if (bccomp($actual->total, $totalVisto, 2) !== 0) {
                throw ValidationException::withMessages(['aprobar' => 'El total cambió mientras lo mirabas. Revisalo y volvé a aprobar.']);
            }

            $actual->forceFill(['estado' => EstadoPresupuesto::Aprobado, 'aprobado_at' => now()])->save();
        });
    }

    public function reabrir(Presupuesto $presupuesto): void
    {
        $presupuesto->forceFill(['estado' => EstadoPresupuesto::Borrador, 'aprobado_at' => null])->save();
    }
}
