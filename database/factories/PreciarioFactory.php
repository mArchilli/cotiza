<?php

namespace Database\Factories;

use App\Models\Preciario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Preciario>
 */
class PreciarioFactory extends Factory
{
    public function definition(): array
    {
        $nombre = 'Preciario '.fake()->unique()->numberBetween(1, 100000);

        return [
            'nombre' => $nombre,
            'slug' => Str::slug($nombre),
            'orden' => 0,
            'activo' => true,
        ];
    }
}
