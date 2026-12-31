<?php

namespace Database\Factories;

use App\Enums\TipoItem;
use App\Models\Item;
use App\Models\Rubro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rubro_id' => Rubro::factory(),
            'codigo' => '1.'.fake()->unique()->numberBetween(1, 9999),
            'tipo' => TipoItem::Partida,
            'designacion' => fake()->sentence(),
            'unidad' => 'm2',
            'orden' => 0,
        ];
    }

    public function titulo(): static
    {
        return $this->state(['tipo' => TipoItem::Titulo, 'unidad' => null]);
    }
}
