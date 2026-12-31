<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('un invitado va al login', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with(['/dashboard', '/admin', '/profile']);

test('un contratista recibe 403 en el panel de administración', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden();
});

test('el superadmin entra al panel de administración', function () {
    $this->actingAs(User::factory()->superadmin()->create())
        ->get('/admin')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Panel')
            ->where('auth.user.rol', 'superadmin'));
});

test('cualquier usuario logueado entra al dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('auth.user.rol', 'contratista')
            ->missing('auth.user.password'));
});

test('la ruta de registro no existe', function () {
    expect(Route::has('register'))->toBeFalse();

    $this->get('/register')->assertNotFound();
    $this->post('/register', [])->assertNotFound();
});

test('un usuario inactivo no puede loguearse y ve el aviso en español', function () {
    $user = User::factory()->inactivo()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors([
            'email' => 'Tu cuenta está desactivada. Comunicate con el administrador.',
        ]);

    $this->assertGuest();
});

test('con contraseña incorrecta no se revela que la cuenta está inactiva', function () {
    $user = User::factory()->inactivo()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'otra-clave'])
        ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);

    $this->assertGuest();
});

test('si se desactiva a un usuario con sesión abierta, se le cierra', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $user->forceFill(['activo' => false])->save();

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
});
