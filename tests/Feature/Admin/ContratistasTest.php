<?php

use App\Enums\Rol;
use App\Models\User;
use App\Notifications\InvitacionContratista;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Pagina;

beforeEach(function () {
    $this->withoutVite();
    Notification::fake();
    $this->admin = User::factory()->superadmin()->create(['email' => 'duenio@example.com']);
});

const DATOS = [
    'name' => 'Ana Pérez',
    'email' => 'ana@example.com',
    'empresa' => 'Obras del Sur',
    'telefono' => '11 5555-5555',
    'notas_internas' => 'Paga por trimestre.',
];

/** La última invitación mandada a ese usuario. */
function enlaceDe(User $usuario): string
{
    return Notification::sent($usuario, InvitacionContratista::class)->last()->url;
}

/** Entra al enlace como visitante y elige la contraseña. */
function elegirContrasenia(string $enlace, string $email)
{
    $token = basename(parse_url($enlace, PHP_URL_PATH));

    return test()->post(route('invitacion.guardar'), [
        'token' => $token,
        'email' => $email,
        'password' => 'clave-nueva-123',
        'password_confirmation' => 'clave-nueva-123',
    ]);
}

test('un contratista recibe 403 en todas las rutas de contratistas', function () {
    $otro = User::factory()->create();
    $this->actingAs(User::factory()->create());

    $rutas = [
        ['get', route('admin.contratistas')],
        ['get', route('admin.contratistas.create')],
        ['post', route('admin.contratistas.store')],
        ['get', route('admin.contratistas.edit', $otro)],
        ['put', route('admin.contratistas.update', $otro)],
        ['post', route('admin.contratistas.invitar', $otro)],
        ['post', route('admin.contratistas.desactivar', $otro)],
        ['post', route('admin.contratistas.reactivar', $otro)],
    ];

    foreach ($rutas as [$metodo, $url]) {
        $this->{$metodo}($url)->assertForbidden();
    }

    expect($otro->refresh()->activo)->toBeTrue();
    Notification::assertNothingSent();
});

test('crea un contratista, lo invita y el enlace permite elegir contraseña e ingresar', function () {
    $respuesta = $this->actingAs($this->admin)->post(route('admin.contratistas.store'), DATOS);
    $usuario = User::where('email', 'ana@example.com')->sole();

    $respuesta->assertRedirect(route('admin.contratistas.edit', $usuario));
    expect($usuario->rol)->toBe(Rol::Contratista)
        ->and($usuario->activo)->toBeTrue()
        ->and($usuario->empresa)->toBe('Obras del Sur')
        ->and($usuario->notas_internas)->toBe('Paga por trimestre.');
    Notification::assertSentTo($usuario, InvitacionContratista::class);

    $enlace = enlaceDe($usuario);
    // El modal ofrece el mismo enlace que va en el correo.
    $this->get(route('admin.contratistas.edit', $usuario))->assertInertia(fn (Pagina $pagina) => $pagina
        ->where('invitacion.url', $enlace)
        ->where('invitacion.horas', 72));

    $correo = Notification::sent($usuario, InvitacionContratista::class)->last()->toMail($usuario);
    expect($correo->subject)->toBe('Te damos la bienvenida a Cotizá')
        ->and($correo->actionText)->toBe('Elegir mi contraseña');

    auth()->logout();
    $this->travel(48)->hours();

    $this->get($enlace)->assertInertia(fn (Pagina $pagina) => $pagina
        ->component('Auth/ResetPassword')
        ->where('invitacion', true)
        ->where('email', 'ana@example.com'));

    elegirContrasenia($enlace, $usuario->email)->assertSessionHasNoErrors()->assertRedirect(route('login'));

    $this->post(route('login'), ['email' => 'ana@example.com', 'password' => 'clave-nueva-123']);
    $this->assertAuthenticatedAs($usuario);
});

test('la invitación vence, sirve una sola vez y no vale como recuperación de contraseña', function () {
    $this->actingAs($this->admin)->post(route('admin.contratistas.store'), DATOS);
    $usuario = User::where('email', 'ana@example.com')->sole();
    $enlace = enlaceDe($usuario);
    $token = basename(parse_url($enlace, PHP_URL_PATH));
    auth()->logout();

    expect(Password::tokenExists($usuario, $token))->toBeFalse();

    elegirContrasenia($enlace, $usuario->email)->assertSessionHasNoErrors();
    elegirContrasenia($enlace, $usuario->email)->assertSessionHasErrors('email');

    $this->actingAs($this->admin)->post(route('admin.contratistas.invitar', $usuario));
    auth()->logout();
    $this->travel(73)->hours();

    elegirContrasenia(enlaceDe($usuario), $usuario->email)->assertSessionHasErrors('email');
});

test('el rol no se puede elegir desde el formulario', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.contratistas.store'), DATOS + ['rol' => 'superadmin', 'activo' => false]);
    $usuario = User::where('email', 'ana@example.com')->sole();

    expect($usuario->rol)->toBe(Rol::Contratista)->and($usuario->activo)->toBeTrue();

    $this->put(route('admin.contratistas.update', $usuario), ['name' => 'Ana', 'email' => 'ana@example.com', 'rol' => 'superadmin'])
        ->assertSessionHasNoErrors();

    expect($usuario->refresh()->rol)->toBe(Rol::Contratista)
        ->and($usuario->name)->toBe('Ana')
        ->and(User::where('rol', Rol::Superadmin)->count())->toBe(1);
});

test('el correo repetido da un error en español', function (string $email) {
    User::factory()->create(['email' => 'ana@example.com']);

    $this->actingAs($this->admin)
        ->post(route('admin.contratistas.store'), [...DATOS, 'email' => $email])
        ->assertSessionHasErrors(['email' => 'Ya hay una cuenta con ese correo.']);

    Notification::assertNothingSent();
})->with(['otro contratista' => ['ANA@example.com '], 'el superadmin' => ['duenio@example.com']]);

test('busca y filtra por estado, sin mostrar al superadmin', function () {
    User::factory()->create(['name' => 'Ana', 'empresa' => 'Obras del Sur', 'email' => 'ana@example.com']);
    User::factory()->inactivo()->create(['name' => 'Beto', 'empresa' => 'Norte SA', 'email' => 'beto@example.com']);
    $this->actingAs($this->admin);

    $nombres = function (array $filtros): array {
        $respuesta = test()->get(route('admin.contratistas', $filtros));

        return array_column($respuesta->viewData('page')['props']['contratistas']['data'], 'nombre');
    };

    expect($nombres([]))->toBe(['Ana', 'Beto'])
        ->and($nombres(['buscar' => 'ana']))->toBe(['Ana'])
        ->and($nombres(['buscar' => 'norte']))->toBe(['Beto'])
        ->and($nombres(['buscar' => 'beto@']))->toBe(['Beto'])
        ->and($nombres(['estado' => 'activos']))->toBe(['Ana'])
        ->and($nombres(['estado' => 'desactivados']))->toBe(['Beto'])
        ->and($nombres(['buscar' => 'ana', 'estado' => 'desactivados']))->toBe([]);

    $this->get(route('dashboard'))->assertInertia(fn (Pagina $pagina) => $pagina
        ->where('contratistas', ['activos' => 1, 'desactivados' => 1]));
});

test('el listado pagina y conserva los filtros', function () {
    User::factory()->count(16)->create();

    $this->actingAs($this->admin)->get(route('admin.contratistas', ['estado' => 'activos']))
        ->assertInertia(fn (Pagina $pagina) => $pagina
            ->has('contratistas.data', 15)
            ->where('contratistas.last_page', 2)
            ->where('contratistas.next_page_url', fn (string $url) => str_contains($url, 'estado=activos')));
});

test('un contratista no ve sus notas internas', function () {
    $usuario = User::factory()->create(['notas_internas' => 'secreto']);

    $this->actingAs($usuario)->get(route('profile.edit'))->assertDontSee('secreto');
    expect($usuario->toArray())->not->toHaveKey('notas_internas');
});

test('desactivar cierra la sesión e impide entrar, y reactivar devuelve el acceso', function () {
    config(['session.driver' => 'database']);
    $usuario = User::factory()->create(['remember_token' => 'token-viejo']);
    DB::table('sessions')->insert(['id' => 'abierta', 'user_id' => $usuario->id, 'payload' => '', 'last_activity' => time()]);
    $token = Password::broker('invitaciones')->createToken($usuario);

    $this->actingAs($this->admin)->post(route('admin.contratistas.desactivar', $usuario))->assertSessionHas('exito');

    expect($usuario->refresh()->activo)->toBeFalse()
        ->and($usuario->remember_token)->not->toBe('token-viejo')
        ->and(DB::table('sessions')->where('user_id', $usuario->id)->count())->toBe(0)
        ->and(Password::broker('invitaciones')->tokenExists($usuario, $token))->toBeFalse();

    // Reenviar a una cuenta desactivada no manda nada.
    $this->post(route('admin.contratistas.invitar', $usuario))->assertSessionHas('error');
    Notification::assertNothingSent();

    // Una sesión que hubiera quedado viva se corta en el pedido siguiente.
    $this->actingAs($usuario)->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();

    $this->post(route('login'), ['email' => $usuario->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->actingAs($this->admin)->post(route('admin.contratistas.reactivar', $usuario));
    auth()->logout();

    $this->post(route('login'), ['email' => $usuario->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($usuario->refresh());
});

test('desde estas rutas no se alcanza al superadmin', function () {
    $this->actingAs($this->admin);
    $id = $this->admin->id;

    $this->get("/admin/contratistas/{$id}")->assertNotFound();
    $this->put("/admin/contratistas/{$id}", DATOS)->assertNotFound();
    $this->post("/admin/contratistas/{$id}/invitacion")->assertNotFound();
    $this->post("/admin/contratistas/{$id}/desactivar")->assertNotFound();
    $this->post("/admin/contratistas/{$id}/reactivar")->assertNotFound();

    expect($this->admin->refresh())->activo->toBeTrue()->email->toBe('duenio@example.com');
});

test('reenviar la invitación manda un enlace nuevo y anula el anterior', function () {
    $this->actingAs($this->admin)->post(route('admin.contratistas.store'), DATOS);
    $usuario = User::where('email', 'ana@example.com')->sole();
    $primero = enlaceDe($usuario);

    $this->post(route('admin.contratistas.invitar', $usuario))->assertSessionHas('invitacion');

    Notification::assertSentToTimes($usuario, InvitacionContratista::class, 2);
    auth()->logout();

    elegirContrasenia($primero, $usuario->email)->assertSessionHasErrors('email');
    elegirContrasenia(enlaceDe($usuario), $usuario->email)->assertSessionHasNoErrors();
});

test('cambiar el correo anula la invitación mandada al anterior', function () {
    $this->actingAs($this->admin)->post(route('admin.contratistas.store'), DATOS);
    $usuario = User::where('email', 'ana@example.com')->sole();

    $this->put(route('admin.contratistas.update', $usuario), [...DATOS, 'email' => 'otra@example.com'])
        ->assertSessionHasNoErrors();

    expect(DB::table('invitacion_tokens')->count())->toBe(0);
});

test('ingresar actualiza el último acceso sin tocar la fecha de modificación', function () {
    $usuario = User::factory()->create(['updated_at' => now()->subWeek()]);
    $antes = $usuario->refresh()->updated_at;
    expect($usuario->ultimo_acceso_at)->toBeNull();

    $this->post(route('login'), ['email' => $usuario->email, 'password' => 'password']);

    expect($usuario->refresh()->ultimo_acceso_at)->not->toBeNull()
        ->and($usuario->updated_at->equalTo($antes))->toBeTrue()
        ->and(Hash::check('password', $usuario->password))->toBeTrue();
});

test('si el correo falla, la cuenta queda creada y el enlace se puede copiar', function () {
    Notification::swap(new class
    {
        public function send(): void
        {
            throw new RuntimeException('SMTP caído');
        }
    });

    $this->actingAs($this->admin)->post(route('admin.contratistas.store'), DATOS)
        ->assertSessionHas('invitacion', fn (array $invitacion) => $invitacion['enviado'] === false && $invitacion['url'] !== '');

    expect(User::where('email', 'ana@example.com')->exists())->toBeTrue();
});
