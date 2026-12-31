<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

beforeEach(function () {
    $this->withoutVite();
    config(['session.driver' => 'database', 'cotiza.correo_activo' => true]);
});

function sesionAbierta(string $id, User $usuario): void
{
    DB::table('sessions')->insert(['id' => $id, 'user_id' => $usuario->id, 'payload' => '', 'last_activity' => time()]);
}

/** @return list<string> */
function sesionesDe(User $usuario): array
{
    return DB::table('sessions')->where('user_id', $usuario->id)->pluck('id')->all();
}

/** Ingresa desde la pantalla de login y devuelve las cookies de este dispositivo. */
function dispositivo(User $usuario, bool $recordar = false): array
{
    $respuesta = test()->post('/login', ['email' => $usuario->email, 'password' => 'password', 'remember' => $recordar]);
    $nombres = [config('session.cookie'), ...($recordar ? [Auth::guard('web')->getRecallerName()] : [])];

    return collect($nombres)
        ->mapWithKeys(fn (string $nombre) => [$nombre => $respuesta->getCookie($nombre)->getValue()])
        ->all();
}

/** Como el pedido de otro navegador: sin nada en memoria, solo sus cookies. */
function desde(array $cookies)
{
    test()->flushSession();
    Auth::forgetGuards();
    // withCookies suma a las anteriores: se empieza de cero.
    (function () {
        $this->defaultCookies = [];
    })->call(test()->withCookies([]));

    return test()->withCookies($cookies);
}

function cambiarContrasena(array $cookies)
{
    return desde($cookies)->from('/profile')->put('/password', [
        'current_password' => 'password',
        'password' => 'contrasena-nueva',
        'password_confirmation' => 'contrasena-nueva',
    ]);
}

test('cambiar la contraseña borra las otras sesiones y mantiene la actual', function () {
    $usuario = User::factory()->create();
    $ajeno = User::factory()->create();
    $esta = dispositivo($usuario);
    sesionAbierta('celular', $usuario);
    sesionAbierta('de-otro', $ajeno);

    cambiarContrasena($esta)->assertRedirect('/profile');

    expect(Hash::check('contrasena-nueva', $usuario->fresh()->password))->toBeTrue();

    expect(sesionesDe($usuario))->toBe([$esta[config('session.cookie')]])
        ->and(sesionesDe($ajeno))->toBe(['de-otro']);

    // Sigue adentro y ve el aviso.
    desde($esta)->get('/profile')->assertOk()->assertInertia(fn ($pagina) => $pagina
        ->where('flash.exito', 'Listo. Cerramos tu sesión en los otros dispositivos.'));
    $this->assertAuthenticatedAs($usuario);
});

test('cambiar la contraseña renueva el "Recordarme" de este dispositivo y anula los otros', function () {
    $usuario = User::factory()->create();
    $recordar = Auth::guard('web')->getRecallerName();
    $otro = dispositivo($usuario, recordar: true);
    desde([]);
    $esta = dispositivo($usuario, recordar: true);

    $nueva = cambiarContrasena($esta)->assertCookie($recordar)->getCookie($recordar)->getValue();

    expect($nueva)->not->toBe($esta[$recordar]);

    // Solo con la cookie, como al volver otro día.
    desde([$recordar => $nueva])->get('/dashboard')->assertOk();
    desde([$recordar => $otro[$recordar]])->get('/dashboard')->assertRedirect('/login');
});

test('una sesión con la contraseña anterior deja de servir', function () {
    $usuario = User::factory()->create();
    $esta = dispositivo($usuario);
    desde($esta)->get('/dashboard')->assertOk();

    // Cambiada por otro lado (p. ej. la consola del servidor), sin tocar la tabla.
    $usuario->forceFill(['password' => Hash::make('otra-distinta')])->save();

    desde($esta)->get('/dashboard')->assertRedirect('/login');
});

test('restablecer la contraseña cierra todas las sesiones', function (string $broker, string $ruta) {
    $usuario = User::factory()->create();
    $ajeno = User::factory()->create();
    sesionAbierta('celular', $usuario);
    sesionAbierta('computadora', $usuario);
    sesionAbierta('de-otro', $ajeno);

    $this->post(route($ruta), [
        'token' => Password::broker($broker)->createToken($usuario),
        'email' => $usuario->email,
        'password' => 'contrasena-nueva',
        'password_confirmation' => 'contrasena-nueva',
    ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

    expect(sesionesDe($usuario))->toBe([])
        ->and(sesionesDe($ajeno))->toBe(['de-otro']);
})->with([
    'olvidé mi contraseña' => ['users', 'password.store'],
    'invitación' => ['invitaciones', 'invitacion.guardar'],
]);
