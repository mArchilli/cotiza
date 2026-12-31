<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SuperadminSeeder extends Seeder
{
    /**
     * Crea el único superadmin. Se puede correr todas las veces que haga falta.
     */
    public function run(): void
    {
        if (User::where('rol', Rol::Superadmin)->exists()) {
            $this->command?->info('Ya existe un superadmin: no se crea otro.');

            return;
        }

        ['name' => $nombre, 'email' => $email, 'password' => $password] = config('cotiza.superadmin');

        if (blank($nombre) || blank($email) || blank($password)) {
            $this->command?->warn('No se creó el superadmin: completá SUPERADMIN_NAME, SUPERADMIN_EMAIL y SUPERADMIN_PASSWORD en el .env.');

            return;
        }

        $email = Str::lower($email);

        if (User::where('email', $email)->exists()) {
            $this->command?->warn("No se creó el superadmin: ya hay otro usuario con el correo {$email}.");

            return;
        }

        (new User)->forceFill([
            'name' => $nombre,
            'email' => $email,
            'password' => $password,
            'rol' => Rol::Superadmin,
            'activo' => true,
            'email_verified_at' => now(),
        ])->save();
    }
}
