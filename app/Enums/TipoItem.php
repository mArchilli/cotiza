<?php

namespace App\Enums;

enum TipoItem: string
{
    /** Encabezado con código y sin precio, ej. "12.1 DESAGÜES CLOACALES". */
    case Titulo = 'titulo';

    /** La línea que se cotiza. */
    case Partida = 'partida';
}
