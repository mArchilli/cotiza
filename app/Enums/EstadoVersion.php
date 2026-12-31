<?php

namespace App\Enums;

enum EstadoVersion: string
{
    case Borrador = 'borrador';
    case Vigente = 'vigente';
    case Archivada = 'archivada';
}
