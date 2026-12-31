<?php

use App\Enums\Rol;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('nadie puede eliminar su propia cuenta', function (Rol $rol) {
    $user = User::factory()->create(['rol' => $rol]);

    $this->actingAs($user)
        ->delete('/profile', ['password' => 'password'])
        ->assertForbidden();

    $this->assertAuthenticatedAs($user);
    $this->assertNotNull($user->fresh());
})->with([Rol::Contratista, Rol::Superadmin]);

test('al guardar el perfil se comparte el mensaje flash', function () {
    $this->actingAs(User::factory()->create())
        ->followingRedirects()
        ->patch('/profile', ['name' => 'Test User', 'email' => 'test@example.com'])
        ->assertInertia(fn (Assert $page) => $page->where('flash.exito', 'Guardamos tus datos.'));
});
