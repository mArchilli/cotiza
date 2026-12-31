<?php

use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Support\Invitaciones;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

/** Arranca la app como en el servidor: APP_ENV=production. */
function enProduccion(): void
{
    app()->detectEnvironment(fn () => 'production');
    (new AppServiceProvider(app()))->boot();
}

/** Manda una invitación con MAIL_MAILER=log y devuelve lo que quedó en el log. */
function logDeUnaInvitacion(): array
{
    $archivo = storage_path('framework/testing/correo.log');
    File::delete($archivo);
    config(['mail.default' => 'log', 'logging.default' => 'single', 'logging.channels.single.path' => $archivo]);
    Log::forgetChannel('single');

    $invitacion = app(Invitaciones::class)->enviar(User::factory()->create());
    $log = File::exists($archivo) ? File::get($archivo) : '';
    File::delete($archivo);

    return [$invitacion, $log];
}

afterEach(fn () => URL::forceScheme(null));

test('en producción los enlaces son siempre https', function () {
    expect(url('/login'))->toStartWith('http://');

    enProduccion();

    expect(url('/login'))->toStartWith('https://')
        ->and(route('login'))->toStartWith('https://');
});

test('detrás del proxy del hosting se reconoce HTTPS', function () {
    $this->withoutVite();

    $this->get('http://cotiza.ejemplo.com/login', ['X-Forwarded-Proto' => 'https'])
        ->assertViewHas('page.encryptHistory', true);
});

test('la IP que manda el proxy no se cree', function () {
    $this->withoutVite();
    $this->get('/login', ['X-Forwarded-For' => '203.0.113.9']);

    expect(request()->ip())->toBe('127.0.0.1');
});

test('en producción el enlace de invitación no queda en el log', function () {
    enProduccion();

    [$invitacion, $log] = logDeUnaInvitacion();

    expect($log)->not->toContain('/invitacion/')
        // No salió ningún correo: el panel pide copiar el enlace.
        ->and($invitacion['enviado'])->toBeFalse()
        ->and($invitacion['url'])->toStartWith('https://');
});

test('en la PC el correo sigue quedando en el log', function () {
    [$invitacion, $log] = logDeUnaInvitacion();

    expect($log)->toContain('/invitacion/')
        ->and($invitacion['enviado'])->toBeTrue();
});

test('Apache manda todo a HTTPS, menos en la PC', function () {
    expect(File::get(public_path('.htaccess')))
        ->toContain('RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]')
        ->toContain('localhost|127');
});

test('el script del servidor se guarda con finales de línea de Linux', function () {
    expect(File::get(base_path('deploy/actualizar.sh')))->not->toContain("\r");
});
