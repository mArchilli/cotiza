<?php

use App\Exportacion\Paleta;
use App\Models\Presupuesto;
use App\Models\User;
use Illuminate\Support\Facades\File;

beforeEach(fn () => $this->withoutVite());

/** El manifest generado por `npm run build`. */
function manifestPwa(): array
{
    return File::json(public_path('manifest.webmanifest'));
}

function serviceWorker(): string
{
    return File::get(public_path('sw.js'));
}

function esperarSinCache($respuesta): void
{
    expect($respuesta->headers->get('Cache-Control'))->toContain('no-store')
        ->and($respuesta->headers->get('Pragma'))->toBe('no-cache');
}

test('el manifest describe la app instalable', function () {
    expect(manifestPwa())
        ->name->toBe('Cotizá')
        ->short_name->toBe('Cotizá')
        ->lang->toBe('es-AR')
        ->start_url->toBe('/dashboard')
        ->scope->toBe('/')
        ->display->toBe('standalone')
        ->theme_color->toBe(Paleta::colores()['marca'])
        ->background_color->toMatch('/^#[0-9A-F]{6}$/i')
        ->description->not->toBeEmpty();
});

test('los íconos del manifest existen y tienen el tamaño que dicen', function () {
    $iconos = collect(manifestPwa()['icons']);

    expect($iconos->pluck('sizes')->all())->toContain('192x192', '512x512')
        ->and($iconos->where('purpose', 'maskable'))->toHaveCount(1);

    foreach ($iconos as $icono) {
        expect($icono['src'])->toStartWith('/iconos/');

        [$ancho, $alto] = getimagesize(public_path($icono['src']));
        expect("{$ancho}x{$alto}")->toBe($icono['sizes']);
    }

    expect(getimagesize(public_path('iconos/apple-touch-icon.png'))[0])->toBe(180);
});

test('la página sin conexión no usa JavaScript y explica qué hacer', function () {
    expect(File::get(public_path('offline.html')))
        ->toContain('No hay conexión a internet')
        ->toContain('Cotizá necesita internet para cargar tus presupuestos.')
        ->toContain('Reintentar')
        ->not->toContain('<script');
});

test('las pantallas y las páginas de error enlazan el manifest', function (string $ruta) {
    $this->get($ruta)
        ->assertSee('<link rel="manifest" href="/manifest.webmanifest">', false)
        ->assertSee('<meta name="apple-mobile-web-app-title" content="Cotizá">', false)
        ->assertSee('rel="apple-touch-icon"', false)
        ->assertSee('<meta name="theme-color"', false);
})->with(['/login', '/no-existe']);

test('las vistas declaran español de Argentina y llegan hasta las zonas seguras', function (string $ruta) {
    $this->get($ruta)
        ->assertSee('<html lang="es-AR">', false)
        ->assertSee('viewport-fit=cover', false);
})->with(['/login', '/no-existe']);

test('la página sin conexión también, y la app instalada pinta detrás de la hora', function () {
    expect(File::get(public_path('offline.html')))
        ->toContain('<html lang="es-AR">')
        ->toContain('viewport-fit=cover');

    $this->get('/login')->assertSee('content="black-translucent"', false);
});

test('lo que ve un usuario logueado no se guarda en el navegador', function () {
    $usuario = User::factory()->create();
    $presupuesto = Presupuesto::factory()->create(['user_id' => $usuario->id]);
    $this->actingAs($usuario);

    foreach (['/dashboard', '/presupuestos', "/presupuestos/{$presupuesto->id}", '/profile'] as $ruta) {
        esperarSinCache($this->get($ruta)->assertOk());
    }

    // También un rechazo.
    esperarSinCache($this->get('/admin')->assertForbidden());
});

test('las pantallas de invitado y las redirecciones tampoco se guardan', function () {
    esperarSinCache($this->get('/login')->assertOk());
    esperarSinCache($this->get('/')->assertOk());
    esperarSinCache($this->get('/dashboard')->assertRedirect('/login'));
});

test('el historial va cifrado y se borra al cerrar sesión', function () {
    $this->actingAs(User::factory()->create());

    $this->get('http://localhost/dashboard')->assertViewHas('page.encryptHistory', true);

    $this->post('http://localhost/logout')->assertRedirect('/');

    $this->get('http://localhost/')->assertViewHas('page.clearHistory', true);
});

test('por http desde otra máquina no se cifra, porque el navegador no puede', function () {
    $this->get('http://192.168.0.10/login')->assertViewHas('page.encryptHistory', false);
});

test('el service worker tiene una versión generada', function () {
    expect(serviceWorker())->toMatch("/^const VERSION = '[0-9a-f]{12}';$/m");
});

test('el service worker solo guarda archivos sin datos de nadie', function () {
    $sw = serviceWorker();

    preg_match('/const PRECARGA = \[(.*?)\];/s', $sw, $lista);
    preg_match_all("/'([^']+)'/", $lista[1], $rutas);

    expect($rutas[1])->not->toBeEmpty();
    foreach ($rutas[1] as $ruta) {
        expect($ruta)->toMatch('#^/(iconos/[\w-]+\.png|manifest\.webmanifest|offline\.html)$#')
            ->and(public_path($ruta))->toBeFile();
    }

    // Lo demás: solo compilados con hash y las fuentes.
    expect($sw)
        ->toContain('const ARCHIVO_COMPILADO = /^\/build\/assets\/')
        ->toContain("const FUENTES = 'https://fonts.bunny.net';")
        ->toContain("request.headers.has('X-Inertia') || !sePuedeGuardar(")
        ->toContain("request.method !== 'GET'");

    // Solo se escribe en la caché en dos lugares: la precarga y deLaCache().
    expect(substr_count($sw, 'cache.put('))->toBe(1)
        ->and(substr_count($sw, 'cache.addAll('))->toBe(1)
        ->and(substr_count($sw, 'deLaCache(request)'))->toBe(2);
});

test('el service worker no guarda las navegaciones', function () {
    preg_match("/if \(request\.mode === 'navigate'\) \{(.*?)\n    \}/s", serviceWorker(), $bloque);

    expect($bloque[1])
        ->toContain("fetch(request).catch(() => caches.match('/offline.html'))")
        ->toContain('return;')
        ->not->toContain('put')
        ->not->toContain('deLaCache');
});
