<?php

use App\Models\User;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

beforeEach(fn () => $this->withoutVite());

function cookieRecordarme(): string
{
    return Auth::guard('web')->getRecallerName();
}

/** Ingresa por la pantalla de login y devuelve la respuesta. */
function ingresar(User $usuario, bool $recordar)
{
    return test()->post('/login', ['email' => $usuario->email, 'password' => 'password', 'remember' => $recordar]);
}

/** Como al volver otro día: sin sesión y sin nadie cargado en memoria. */
function olvidarSesion(): void
{
    test()->flushSession();
    Auth::forgetGuards();
}

test('la tabla de usuarios tiene remember_token', function () {
    expect(Schema::hasColumn('users', 'remember_token'))->toBeTrue();
});

test('con Recordarme se crea la cookie, por un año o más', function () {
    $respuesta = ingresar(User::factory()->create(), true);
    $cookie = $respuesta->getCookie(cookieRecordarme());

    expect($cookie)->not->toBeNull()
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getExpiresTime())->toBeGreaterThan(now()->addYear()->timestamp);
});

test('sin Recordarme no se crea la cookie', function () {
    ingresar(User::factory()->create(), false)->assertCookieMissing(cookieRecordarme());

    $this->assertAuthenticated();
});

test('con la configuración de producción la cookie es Secure y HttpOnly', function () {
    config(['session.secure' => true]);

    $cookie = ingresar(User::factory()->create(), true)->getCookie(cookieRecordarme());

    expect($cookie->isSecure())->toBeTrue()->and($cookie->isHttpOnly())->toBeTrue();
});

test('en producción las cookies son Secure aunque el .env no lo diga', function () {
    $antes = Env::get('APP_ENV');
    $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'production';

    try {
        expect((require config_path('session.php'))['secure'])->toBeTrue();
    } finally {
        $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = $antes;
    }
});

test('sin Recordarme, la sesión termina al cerrar el navegador', function () {
    $cookie = ingresar(User::factory()->create(), false)->getCookie(config('session.cookie'), false);

    // Vencimiento 0: la cookie dura lo que dure abierto el navegador.
    expect($cookie->getExpiresTime())->toBe(0);
});

test('solo con la cookie de recordar, sin sesión, se entra', function () {
    $usuario = User::factory()->create();
    $valor = ingresar($usuario, true)->getCookie(cookieRecordarme())->getValue();
    olvidarSesion();

    $this->withCookie(cookieRecordarme(), $valor)->get('/dashboard')->assertOk();

    $this->assertAuthenticatedAs($usuario);
});

test('sin sesión y sin la cookie, pide ingresar', function () {
    ingresar(User::factory()->create(), false);
    olvidarSesion();

    $this->get('/dashboard')->assertRedirect('/login');
});

test('el pedido que renueva el token también recupera la sesión', function () {
    $usuario = User::factory()->create();
    $valor = ingresar($usuario, true)->getCookie(cookieRecordarme())->getValue();
    olvidarSesion();

    // Es el que usa resources/js/lib/sesion.js después de un 419.
    $this->withCookie(cookieRecordarme(), $valor)->get('/sanctum/csrf-cookie')
        ->assertNoContent()
        ->assertCookie('XSRF-TOKEN');

    $this->assertAuthenticatedAs($usuario);
});

test('cerrar sesión borra la cookie y la anterior deja de servir', function () {
    $usuario = User::factory()->create();
    $valor = ingresar($usuario, true)->getCookie(cookieRecordarme())->getValue();
    $token = $usuario->fresh()->remember_token;

    // El navegador manda la cookie: por eso Laravel sabe que tiene que borrarla.
    $this->withCookie(cookieRecordarme(), $valor)->post('/logout')->assertCookieExpired(cookieRecordarme());

    expect($usuario->fresh()->remember_token)->not->toBe($token);

    // Aunque alguien hubiera guardado la cookie.
    olvidarSesion();
    $this->withCookie(cookieRecordarme(), $valor)->get('/dashboard')->assertRedirect('/login');
});

test('un usuario desactivado no entra con la cookie', function () {
    $usuario = User::factory()->create();
    $valor = ingresar($usuario, true)->getCookie(cookieRecordarme())->getValue();
    $usuario->forceFill(['activo' => false])->save();
    olvidarSesion();

    $this->withCookie(cookieRecordarme(), $valor)->get('/dashboard')->assertRedirect('/login');

    $this->assertGuest();
});
