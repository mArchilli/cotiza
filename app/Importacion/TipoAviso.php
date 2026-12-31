<?php

namespace App\Importacion;

enum TipoAviso: string
{
    case CodigoRepetido = 'Códigos repetidos';
    case SinPrecio = 'Partidas sin precio';
    case PrecioCero = 'Precios en 0';
    case ErrorCelda = 'Errores de celda';
    case UnidadDesconocida = 'Unidades desconocidas';
    case NoInterpretada = 'Filas que no se pudieron interpretar';
}
