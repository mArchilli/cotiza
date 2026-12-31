<?php

namespace App\Listeners;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;

/** Con la contraseña ya elegida, una invitación pendiente deja de servir. */
class AnularInvitacion
{
    public function handle(PasswordReset $evento): void
    {
        Password::broker('invitaciones')->deleteToken($evento->user);
    }
}
