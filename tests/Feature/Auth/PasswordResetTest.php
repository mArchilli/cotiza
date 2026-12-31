<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => config(['cotiza.correo_activo' => true]));

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get('/reset-password/'.$notification->token);

        $response->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});

test('sin correo, la recuperación no existe ni se ofrece', function () {
    config(['cotiza.correo_activo' => false]);
    Notification::fake();
    $user = User::factory()->create();

    $this->get('/forgot-password')->assertNotFound();
    $this->post('/forgot-password', ['email' => $user->email])->assertNotFound();
    $this->get('/reset-password/cualquiera')->assertNotFound();
    $this->post('/reset-password')->assertNotFound();
    $this->withoutVite()->get('/login')->assertInertia(fn ($pagina) => $pagina->where('canResetPassword', false));

    Notification::assertNothingSent();
});

test('con correo, el ingreso ofrece recuperar la contraseña', function () {
    $this->withoutVite()->get('/login')->assertInertia(fn ($pagina) => $pagina->where('canResetPassword', true));
});

test('sin correo, la invitación sigue funcionando', function () {
    config(['cotiza.correo_activo' => false]);

    $this->withoutVite()->get('/invitacion/cualquiera?email=a@b.com')->assertOk();
});
