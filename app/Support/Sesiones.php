<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Las sesiones abiertas de un usuario (tabla del driver "database"). */
class Sesiones
{
    /** Borra las de ese usuario; con $menos, la de este dispositivo sigue abierta. */
    public static function cerrar(User $usuario, ?string $menos = null): void
    {
        DB::connection(config('session.connection'))
            ->table(config('session.table'))
            ->where('user_id', $usuario->getKey())
            ->when($menos, fn ($consulta) => $consulta->where('id', '!=', $menos))
            ->delete();
    }
}
