<?php

namespace Database\Factories;

use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PresupuestoItem>
 */
class PresupuestoItemFactory extends Factory
{
    /** Por defecto es un ítem libre con precio del preciario. */
    public function definition(): array
    {
        return [
            'presupuesto_id' => Presupuesto::factory(),
            'designacion' => fake()->sentence(),
            'unidad' => 'm2',
            'cantidad' => '1',
            'precio_unitario_preciario' => '100',
            'orden' => 0,
        ];
    }
}
