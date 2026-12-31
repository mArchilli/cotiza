<?php

use App\Models\Importacion;
use App\Models\Item;
use App\Models\ItemPrecio;
use App\Models\Preciario;
use App\Models\PreciarioVersion;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use App\Models\Rubro;
use App\Models\User;
use App\Notifications\InvitacionContratista;
use Database\Seeders\PreciarioSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\Planillas;

beforeEach(function () {
    $this->seed(PreciarioSeeder::class);
    $this->withoutVite();
    Storage::fake('local');
    Notification::fake();
    $this->obra = Preciario::where('slug', 'obra')->firstOrFail();
    $this->version = PreciarioVersion::factory()->vigente()->create(['preciario_id' => $this->obra->id]);
    $this->usuario = User::factory()->create();
    $this->actingAs($this->usuario);
});

afterEach(fn () => Planillas::borrarTemporales());

function conClave(string $clave): array
{
    return ['Idempotency-Key' => $clave];
}

function datosNuevo(): array
{
    return ['escuela' => 'EP 1', 'localidad' => 'Azul', 'fecha' => '2026-10-01', 'preciario_id' => test()->obra->id];
}

function propio(): Presupuesto
{
    return Presupuesto::factory()->create(['user_id' => test()->usuario->id, 'preciario_version_id' => test()->version->id]);
}

function itemLibre(): array
{
    return ['designacion' => 'Flete', 'unidad' => 'gl', 'cantidad' => '1', 'modo_precio' => 'total_manual', 'total_manual' => '1000'];
}

test('la misma clave crea un solo presupuesto y la segunda respuesta va al mismo lugar', function (string $cache) {
    config(['cache.default' => $cache]);
    Cache::flush();
    $clave = (string) Str::uuid();

    $primera = $this->post(route('presupuestos.store'), datosNuevo(), conClave($clave))->assertRedirect();
    $segunda = $this->post(route('presupuestos.store'), datosNuevo(), conClave($clave));

    expect(Presupuesto::count())->toBe(1);
    $segunda->assertRedirect($primera->headers->get('Location'))
        ->assertSessionHas('exito', 'Creamos el presupuesto.');
})->with(['array', 'database', 'file']);

test('claves distintas crean dos, y sin clave todo sigue como antes', function (array $primera, array $segunda) {
    $this->post(route('presupuestos.store'), datosNuevo(), $primera)->assertRedirect();
    $this->post(route('presupuestos.store'), datosNuevo(), $segunda)->assertRedirect();

    expect(Presupuesto::count())->toBe(2);
})->with([
    'claves distintas' => [conClave('aaaaaaaaaaaaaaaaaaaa'), conClave('bbbbbbbbbbbbbbbbbbbb')],
    'sin clave' => [[], []],
    'clave que no vale' => [conClave('1'), conClave('1')],
]);

test('la clave de un usuario no sirve para otro', function () {
    $clave = (string) Str::uuid();
    $this->post(route('presupuestos.store'), datosNuevo(), conClave($clave))->assertRedirect();

    $otro = User::factory()->create();
    $this->actingAs($otro)->post(route('presupuestos.store'), datosNuevo(), conClave($clave))->assertRedirect();

    expect(Presupuesto::where('user_id', $otro->id)->count())->toBe(1)
        ->and(Presupuesto::count())->toBe(2);
});

test('la clave vale 24 horas', function () {
    $clave = (string) Str::uuid();
    $this->post(route('presupuestos.store'), datosNuevo(), conClave($clave));

    $this->travel(23)->hours();
    $this->post(route('presupuestos.store'), datosNuevo(), conClave($clave));
    expect(Presupuesto::count())->toBe(1);

    $this->travel(2)->hours();
    $this->post(route('presupuestos.store'), datosNuevo(), conClave($clave));
    expect(Presupuesto::count())->toBe(2);
});

test('un envío que falló no queda guardado: corregido, se crea', function () {
    $clave = (string) Str::uuid();

    $this->post(route('presupuestos.store'), ['escuela' => ''] + datosNuevo(), conClave($clave))->assertSessionHasErrors('escuela');
    $this->post(route('presupuestos.store'), datosNuevo(), conClave($clave))->assertSessionHasNoErrors();

    expect(Presupuesto::count())->toBe(1);
});

test('duplicar dos veces con la misma clave hace una sola copia', function () {
    $original = propio();
    $clave = (string) Str::uuid();

    $primera = $this->post(route('presupuestos.duplicar', $original), [], conClave($clave));
    $this->post(route('presupuestos.duplicar', $original), [], conClave($clave))
        ->assertRedirect($primera->headers->get('Location'));

    expect(Presupuesto::count())->toBe(2);
});

test('la misma clave para copiar otro presupuesto no devuelve la copia del primero', function () {
    [$uno, $dos] = [propio(), propio()];
    $clave = (string) Str::uuid();

    $this->post(route('presupuestos.duplicar', $uno), [], conClave($clave));
    $this->post(route('presupuestos.duplicar', $dos), [], conClave($clave));

    expect(Presupuesto::count())->toBe(4);
});

test('un ítem libre repetido no se duplica y la respuesta trae la ficha de ahora', function () {
    $presupuesto = propio();
    $url = route('presupuestos.items.libre', $presupuesto);
    $clave = (string) Str::uuid();

    $fila = $this->postJson($url, itemLibre(), conClave($clave))->assertOk()->json('fila');
    // Mientras tanto se cargó otra cosa.
    $this->postJson($url, ['designacion' => 'Volquete'] + itemLibre())->assertOk();

    $repetida = $this->postJson($url, itemLibre(), conClave($clave))->assertOk();

    expect(PresupuestoItem::count())->toBe(2)
        ->and($repetida->json('fila'))->toBe($fila)
        ->and($repetida->json('existente'))->toBeFalse()
        ->and($repetida->json('totales.total'))->toBe('2000.00');
});

test('agregar desde el buscador repetido responde lo mismo que la primera vez', function () {
    $presupuesto = propio();
    $item = Item::factory()->create(['rubro_id' => Rubro::factory(), 'unidad' => 'u']);
    ItemPrecio::factory()->create(['item_id' => $item->id, 'preciario_version_id' => $this->version->id, 'precio_unitario' => '100']);
    $url = route('presupuestos.items.store', $presupuesto);
    $clave = (string) Str::uuid();

    $this->postJson($url, ['item_id' => $item->id], conClave($clave))->assertJsonPath('existente', false);
    $this->postJson($url, ['item_id' => $item->id], conClave($clave))->assertJsonPath('existente', false);
    // Con otra clave sigue valiendo la regla de siempre.
    $this->postJson($url, ['item_id' => $item->id], conClave((string) Str::uuid()))->assertJsonPath('existente', true);

    expect(PresupuestoItem::count())->toBe(1);
});

test('crear un contratista dos veces manda una sola invitación y muestra el mismo enlace', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $datos = ['name' => 'Ana Pérez', 'email' => 'ana@example.com'];
    $clave = (string) Str::uuid();

    $primera = $this->post(route('admin.contratistas.store'), $datos, conClave($clave));
    $invitacion = session('invitacion');

    // Sin la clave, el segundo daría "ese correo ya existe".
    $this->post(route('admin.contratistas.store'), $datos, conClave($clave))
        ->assertRedirect($primera->headers->get('Location'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('invitacion', $invitacion);

    $usuario = User::where('email', 'ana@example.com')->sole();
    Notification::assertSentToTimes($usuario, InvitacionContratista::class, 1);
});

test('subir dos veces el mismo archivo deja una sola carga, y confirmarla dos veces una sola versión', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $filas = Planillas::filas([['12', null, 'SANITARIA'], ['12.3', null, 'Artefactos'], [null, '1', 'Lavatorio', 'u', 10]]);
    $subir = fn (string $clave) => $this->post(route('admin.importaciones.store'), [
        'preciario_id' => $this->obra->id,
        'archivo' => new UploadedFile(Planillas::xlsx($filas), 'obra.xlsx', test: true),
    ], conClave($clave));
    $clave = (string) Str::uuid();

    $primera = $subir($clave)->assertSessionHasNoErrors();
    $subir($clave)->assertRedirect($primera->headers->get('Location'));

    $importacion = Importacion::sole();
    expect(Storage::disk('local')->allFiles(Importacion::CARPETA))->toHaveCount(1);

    $this->patch(route('admin.importaciones.guardar-configuracion', $importacion), ['hoja' => 'PRESUPUESTO BASE', 'mes_base' => '2026-09']);
    $versiones = PreciarioVersion::count();
    $confirmar = fn () => $this->post(route('admin.importaciones.confirmar', $importacion), ['vigente' => true], conClave($clave));

    $confirmar()->assertRedirect(route('admin.preciarios'))->assertSessionHas('exito');
    $confirmar()->assertRedirect(route('admin.preciarios'))->assertSessionHas('exito')->assertSessionMissing('error');

    expect(PreciarioVersion::count())->toBe($versiones + 1);
});

test('si el primer envío sigue en curso, el segundo no crea nada', function () {
    config(['cotiza.envios.espera_segundos' => 0]);
    $clave = (string) Str::uuid();
    $id = 'envio:'.$this->usuario->id.':'.hash('sha256', "presupuestos|{$clave}");
    Cache::lock("{$id}:en-curso", 60)->get();

    $this->post(route('presupuestos.store'), datosNuevo(), conClave($clave))
        ->assertStatus(409)
        ->assertSee('todavía se está guardando');

    expect(Presupuesto::count())->toBe(0);
});

// La parte del navegador se prueba a mano; acá, que no se desenchufe.
test('la clave de cada envío se pone al arrancar la app', function () {
    expect(File::get(resource_path('js/app.jsx')))->toContain("import './lib/envios';")
        ->and(File::get(resource_path('js/lib/envios.js')))->toContain("'Idempotency-Key'");
});
