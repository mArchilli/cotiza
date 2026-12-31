<?php

namespace App\Exportacion;

use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

/** "Presupuesto P-0001 - <escuela>.pdf", válido en Windows, Android e iPhone. */
class NombreArchivo
{
    private const LARGO_ESCUELA = 100;

    public static function de(string $etiqueta, string $escuela, string $extension): string
    {
        // Fuera los caracteres prohibidos en nombres de archivo y los de control.
        $limpia = preg_replace('~[\\\\/:*?"<>|%\p{C}]+~u', ' ', $escuela);
        $limpia = trim(preg_replace('~\s+~u', ' ', $limpia), ' .');
        $limpia = rtrim(mb_substr($limpia, 0, self::LARGO_ESCUELA), ' .');

        return "Presupuesto {$etiqueta}".($limpia === '' ? '' : " - {$limpia}").".{$extension}";
    }

    /** Content-Disposition con las tildes y la ñ, y una versión sin ellas de respaldo. */
    public static function disposicion(string $disposicion, string $nombre): string
    {
        $respaldo = preg_replace('~[^\x20-\x7e]|%~', '_', Str::ascii($nombre));

        return HeaderUtils::makeDisposition($disposicion, $nombre, $respaldo);
    }
}
