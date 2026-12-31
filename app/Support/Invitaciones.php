<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\InvitacionContratista;
use Illuminate\Support\Facades\Password;
use Throwable;

class Invitaciones
{
    /**
     * Genera un enlace nuevo (anula el anterior) y lo manda por correo.
     * Si el correo falla, el enlace igual sirve: se puede copiar desde el panel.
     *
     * @return array{nombre: string, email: string, url: string, horas: int, enviado: bool}
     */
    public function enviar(User $usuario): array
    {
        $url = route('invitacion', [
            'token' => Password::broker('invitaciones')->createToken($usuario),
            'email' => $usuario->email,
        ]);
        $horas = intdiv((int) config('auth.passwords.invitaciones.expire'), 60);
        // En producción sin correo configurado no sale nada: se pasa el enlace a mano.
        $enviado = ! (app()->isProduction() && config('mail.default') === 'log');

        try {
            $usuario->notify(new InvitacionContratista($url, $horas));
        } catch (Throwable $error) {
            report($error);
            $enviado = false;
        }

        return ['nombre' => $usuario->name, 'email' => $usuario->email, 'url' => $url, 'horas' => $horas, 'enviado' => $enviado];
    }

    /** Anula los enlaces pendientes, de invitación y de recuperación. */
    public function anular(User $usuario): void
    {
        Password::broker('invitaciones')->deleteToken($usuario);
        Password::broker()->deleteToken($usuario);
    }
}
