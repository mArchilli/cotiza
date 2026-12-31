<?php

namespace Database\Seeders;

use App\Models\Preciario;
use Illuminate\Database\Seeder;

class PreciarioSeeder extends Seeder
{
    /**
     * Crea los preciarios iniciales si faltan. No pisa los que ya existen.
     */
    public function run(): void
    {
        $preciarios = [
            'obra' => ['nombre' => 'Obra', 'orden' => 1],
            'fondo-compensador' => ['nombre' => 'Fondo Compensador', 'orden' => 2],
        ];

        foreach ($preciarios as $slug => $datos) {
            Preciario::firstOrCreate(['slug' => $slug], $datos);
        }
    }
}
