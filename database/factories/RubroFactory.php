<?php

namespace Database\Factories;

use App\Models\Rubro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rubro>
 */
class RubroFactory extends Factory
{
    public function definition(): array
    {
        return [
            'numero' => fake()->unique()->numberBetween(1, 9999),
            'nombre' => mb_strtoupper(fake()->words(3, true)),
            'orden' => 0,
        ];
    }
}
