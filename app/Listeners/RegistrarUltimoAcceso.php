<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;

class RegistrarUltimoAcceso
{
    public function handle(Login $evento): void
    {
        $usuario = $evento->user;
        // Ingresar no cuenta como modificar la cuenta.
        $usuario->timestamps = false;
        $usuario->forceFill(['ultimo_acceso_at' => now()])->saveQuietly();
        $usuario->timestamps = true;
    }
}
