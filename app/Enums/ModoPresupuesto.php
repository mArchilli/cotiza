<?php

namespace App\Enums;

/** Cómo se cargan los ítems. Se elige al crear y no cambia. */
enum ModoPresupuesto: string
{
    case Preciario = 'preciario';
    case Manual = 'manual';
}
