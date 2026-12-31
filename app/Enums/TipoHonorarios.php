<?php

namespace App\Enums;

/** Honorarios del representante técnico: un % del total de obra o un monto fijo. */
enum TipoHonorarios: string
{
    case Porcentaje = 'porcentaje';
    case Monto = 'monto';
}
