<?php

namespace App\Enums;

enum ModoPrecio: string
{
    /** El precio de la versión del preciario. */
    case Preciario = 'preciario';

    /** Un precio unitario propio, que pisa al del preciario. */
    case UnitarioManual = 'unitario_manual';

    /** Un total cargado a mano, sin cantidad × unitario. */
    case TotalManual = 'total_manual';
}
