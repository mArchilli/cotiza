<?php

namespace App\Presupuestos;

use App\Enums\TipoHonorarios;
use App\Models\Presupuesto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Honorarios del representante técnico: se suman después del total de obra. */
class HonorariosPresupuesto
{
    private const TOTAL_MAXIMO = '1000000000000000';

    public function __construct(private CalculadoraPresupuesto $calculadora) {}

    /**
     * Cómo quedaría, sin escribir nada.
     *
     * @return array{totalObra: string, honorarios: string, total: string}
     */
    public function probar(Presupuesto $presupuesto, TipoHonorarios $tipo, string $valor): array
    {
        $honorarios = $this->calculadora->honorarios($presupuesto->total_obra, $tipo, $valor);
        $total = bcadd($presupuesto->total_obra, $honorarios, 2);

        if (bccomp($total, self::TOTAL_MAXIMO, 2) > 0) {
            throw ValidationException::withMessages(['valor' => 'El total quedaría demasiado grande. Probá con un número más chico.']);
        }

        return ['totalObra' => $presupuesto->total_obra, 'honorarios' => $honorarios, 'total' => $total];
    }

    public function aplicar(Presupuesto $presupuesto, TipoHonorarios $tipo, string $valor): void
    {
        $this->guardar($presupuesto, $tipo, $valor);
    }

    public function quitar(Presupuesto $presupuesto): void
    {
        $this->guardar($presupuesto, null, null);
    }

    private function guardar(Presupuesto $presupuesto, ?TipoHonorarios $tipo, ?string $valor): void
    {
        DB::transaction(function () use ($presupuesto, $tipo, $valor) {
            $actual = Presupuesto::whereKey($presupuesto->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $actual);

            if ($tipo !== null) {
                $this->probar($actual, $tipo, $valor);
            }

            $actual->forceFill(['honorarios_tipo' => $tipo, 'honorarios_valor' => $valor])->save();
            $this->calculadora->recalcular($actual);
            $presupuesto->setRawAttributes($actual->getAttributes(), true);
        });
    }
}
