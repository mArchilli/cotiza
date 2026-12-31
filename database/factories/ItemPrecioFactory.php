<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\ItemPrecio;
use App\Models\PreciarioVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemPrecio>
 */
class ItemPrecioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'preciario_version_id' => PreciarioVersion::factory(),
            'item_id' => Item::factory(),
            'precio_unitario' => fake()->numberBetween(100, 900000).'.'.fake()->numerify('####'),
        ];
    }
}
