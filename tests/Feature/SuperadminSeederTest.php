<?php

use App\Enums\Rol;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    config(['cotiza.superadmin' => [
        'name' => 'Dueño',
        'email' => 'Duenio@example.com',
        'password' => 'clave-de-prueba',
    ]]);
});

test('el seeder crea al superadmin', function () {
    $this->seed(DatabaseSeeder::class);

    $user = User::sole();

    expect($user->rol)->toBe(Rol::Superadmin)
        ->and($user->esSuperadmin())->toBeTrue()
        ->and($user->activo)->toBeTrue()
        ->and($user->email)->toBe('duenio@example.com')
        ->and(Hash::check('clave-de-prueba', $user->password))->toBeTrue();
});

test('el seeder no duplica al superadmin', function () {
    $this->seed(DatabaseSeeder::class);
    config(['cotiza.superadmin.email' => 'otro@example.com']);
    $this->seed(DatabaseSeeder::class);

    expect(User::where('rol', Rol::Superadmin)->count())->toBe(1);
});

test('el seeder no crea nada si faltan las variables', function () {
    config(['cotiza.superadmin.password' => '']);

    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(0);
});
