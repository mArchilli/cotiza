<?php

namespace Database\Factories;

use App\Models\PreciarioVersion;
use App\Models\Presupuesto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Presupuesto>
 */
class PresupuestoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'numero' => fake()->unique()->numberBetween(1, 100000),
            'escuela' => 'EP '.fake()->numberBetween(1, 99),
            'localidad' => fake()->city(),
            'fecha' => '2026-10-01',
            'estado' => 'borrador',
            'preciario_version_id' => PreciarioVersion::factory(),
            'preciario_id' => fn (array $datos) => PreciarioVersion::find($datos['preciario_version_id'])->preciario_id,
        ];
    }
}
