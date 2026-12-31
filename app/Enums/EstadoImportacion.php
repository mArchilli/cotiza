<?php

namespace App\Enums;

enum EstadoImportacion: string
{
    case Pendiente = 'pendiente';
    case Aplicada = 'aplicada';
    case Descartada = 'descartada';
}
