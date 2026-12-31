<?php

namespace Database\Factories;

use App\Enums\EstadoVersion;
use App\Models\Preciario;
use App\Models\PreciarioVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PreciarioVersion>
 */
class PreciarioVersionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'preciario_id' => Preciario::factory(),
            'mes_base' => '2026-09-01',
            'estado' => EstadoVersion::Borrador,
        ];
    }

    public function vigente(): static
    {
        return $this->state(['estado' => EstadoVersion::Vigente, 'confirmada_at' => now()]);
    }

    public function archivada(): static
    {
        return $this->state(['estado' => EstadoVersion::Archivada, 'confirmada_at' => now()]);
    }
}
