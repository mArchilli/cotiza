<?php

namespace App\Exportacion;

use Illuminate\Support\Facades\File;

/** Colores del PDF y el Excel, generados desde tailwind.config.js (scripts/paleta-pdf.js). */
class Paleta
{
    /** @return array<string, string> nombre => "#RRGGBB" */
    public static function colores(): array
    {
        return File::json(resource_path('pdf/paleta.json'));
    }
}
