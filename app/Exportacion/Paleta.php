<?php

namespace App\Exportacion;

use Illuminate\Support\Facades\File;

/** Colores del PDF y el Excel, generados desde tailwind.config.js (scripts/paleta-pdf.js). */
class Paleta
{
    /** @return array<string, string> nombre => "#RRGGBB" */
    public static function colores(): array
    {
        return array_filter(self::archivo(), is_string(...));
    }

    /** @return list<array{nombre: string, color: string}> los que se ofrecen para los PDF */
    public static function sugeridos(): array
    {
        return self::archivo()['sugeridos'];
    }

    /** Lo que necesita el campo "Color de sus PDF". */
    public static function paraElegir(): array
    {
        $colores = self::colores();

        return [
            'sugeridos' => self::sugeridos(),
            'porDefecto' => $colores['marca'],
            'clara' => $colores['blanco'],
            'oscura' => $colores['texto'],
        ];
    }

    private static function archivo(): array
    {
        return File::json(resource_path('pdf/paleta.json'));
    }
}
