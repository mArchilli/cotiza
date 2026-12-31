<?php

use App\Enums\ModoPrecio;
use App\Enums\TipoAjuste;
use App\Models\Item;
use App\Models\ItemPrecio;
use App\Models\Preciario;
use App\Models\PreciarioVersion;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use App\Models\Rubro;
use App\Models\User;
use App\Presupuestos\CalculadoraPresupuesto;
use Database\Seeders\PreciarioSeeder;
use Inertia\Testing\AssertableInertia as Pagina;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(PreciarioSeeder::class);
    $this->obra = Preciario::where('slug', 'obra')->firstOrFail();
    $this->fondo = Preciario::where('slug', 'fondo-compensador')->firstOrFail();
    $this->version = PreciarioVersion::factory()->vigente()->create(['preciario_id' => $this->obra->id]);
    $this->usuario = User::factory()->create();
});

function datosAlta(array $datos = []): array
{
    return $datos + ['escuela' => 'EP 1', 'localidad' => 'La Plata', 'fecha' => '2026-10-05'];
}

function presupuestoDe(User $usuario, array $datos = []): Presupuesto
{
    return Presupuesto::factory()->create($datos + [
        'user_id' => $usuario->id,
        'preciario_version_id' => test()->version->id,
    ]);
}

test('crear guarda la versión vigente del preciario elegido', function () {
    PreciarioVersion::factory()->archivada()->create(['preciario_id' => $this->obra->id]);

    $this->actingAs($this->usuario)->post(route('presupuestos.store'), [
        'escuela' => 'Escuela 12',
        'localidad' => 'Tolosa',
        'fecha' => '2026-10-05',
        'preciario_id' => $this->obra->id,
        // Nada de esto se puede elegir desde el formulario.
        'numero' => 99,
        'user_id' => 1234,
        'total' => '5000',
    ])->assertSessionHasNoErrors();

    $presupuesto = Presupuesto::sole();

    expect($presupuesto->preciario_version_id)->toBe($this->version->id)
        ->and($presupuesto->user_id)->toBe($this->usuario->id)
        ->and($presupuesto->etiqueta())->toBe('P-0001')
        ->and($presupuesto->total)->toBe('0.00')
        ->and($presupuesto->fecha->toDateString())->toBe('2026-10-05');
});

test('no se puede crear con un preciario sin versión vigente', function () {
    PreciarioVersion::factory()->create(['preciario_id' => $this->fondo->id]);

    $this->actingAs($this->usuario)
        ->post(route('presupuestos.store'), datosAlta(['preciario_id' => $this->fondo->id]))
        ->assertSessionHasErrors('preciario_id');

    expect(Presupuesto::count())->toBe(0);

    $this->get(route('presupuestos.create'))->assertInertia(fn (Pagina $pagina) => $pagina
        ->where('preciarios.0.mesBase', '2026-09-01')
        ->where('preciarios.1.mesBase', null));
});

test('el número es correlativo por usuario y no se reutiliza', function () {
    $otro = User::factory()->create();
    $crear = function (User $usuario): Presupuesto {
        test()->actingAs($usuario)->post(route('presupuestos.store'), datosAlta(['preciario_id' => test()->obra->id]));

        return Presupuesto::latest('id')->firstOrFail();
    };

    expect($crear($this->usuario)->numero)->toBe(1);
    $segundo = $crear($this->usuario);
    expect($segundo->numero)->toBe(2)->and($crear($otro)->numero)->toBe(1);

    $segundo->delete();

    expect($crear($this->usuario)->numero)->toBe(3);
});

test('nadie accede a presupuestos ajenos, ni el superadmin', function (bool $superadmin) {
    $ajeno = presupuestoDe($this->usuario, ['escuela' => 'Original']);
    $this->actingAs($superadmin ? User::factory()->superadmin()->create() : User::factory()->create());

    $this->get(route('presupuestos.show', $ajeno))->assertForbidden();
    $this->get(route('presupuestos.edit', $ajeno))->assertForbidden();
    $this->put(route('presupuestos.update', $ajeno), datosAlta(['escuela' => 'Pisado']))->assertForbidden();
    $this->post(route('presupuestos.duplicar', $ajeno))->assertForbidden();
    $this->delete(route('presupuestos.destroy', $ajeno))->assertForbidden();
    $this->get(route('presupuestos.index'))->assertInertia(fn (Pagina $pagina) => $pagina->has('presupuestos.data', 0));

    expect($ajeno->refresh()->escuela)->toBe('Original')
        ->and($ajeno->trashed())->toBeFalse()
        ->and(Presupuesto::count())->toBe(1);
})->with(['contratista' => [false], 'superadmin' => [true]]);

test('editar cambia los datos pero no el preciario', function () {
    $presupuesto = presupuestoDe($this->usuario);

    $this->actingAs($this->usuario)
        ->put(route('presupuestos.update', $presupuesto), datosAlta(['escuela' => 'Nuevo', 'preciario_id' => $this->fondo->id]))
        ->assertRedirect(route('presupuestos.show', $presupuesto));

    expect($presupuesto->refresh()->escuela)->toBe('Nuevo')
        ->and($presupuesto->preciario_id)->toBe($this->obra->id);
});

test('recalcular guarda importes y totales, y la ficha agrupa por rubro', function () {
    $rubro = Rubro::factory()->create(['numero' => 3, 'nombre' => 'MAMPOSTERÍA']);
    $presupuesto = presupuestoDe($this->usuario, ['ajuste_tipo' => TipoAjuste::Porcentaje, 'ajuste_valor' => '20']);
    $agregar = fn (array $datos) => PresupuestoItem::factory()->create($datos + ['presupuesto_id' => $presupuesto->id]);
    $agregar(['orden' => 1, 'rubro_id' => $rubro->id, 'cantidad' => '2', 'precio_unitario_preciario' => '100.5000']);
    $agregar(['orden' => 2, 'modo_precio' => ModoPrecio::TotalManual, 'total_manual' => '99.99']);
    $agregar(['orden' => 3, 'rubro_id' => $rubro->id, 'modo_precio' => ModoPrecio::UnitarioManual, 'precio_unitario_manual' => '33.3333']);

    app(CalculadoraPresupuesto::class)->recalcular($presupuesto);

    expect($presupuesto->subtotal)->toBe('334.32')
        ->and($presupuesto->total)->toBe('401.18')
        ->and($presupuesto->items()->pluck('importe_base')->all())->toBe(['201.00', '99.99', '33.33'])
        ->and($presupuesto->items()->pluck('importe_final')->all())->toBe(['241.20', '119.99', '39.99']);

    $this->actingAs($this->usuario)->get(route('presupuestos.show', $presupuesto))->assertInertia(fn (Pagina $pagina) => $pagina
        ->component('Presupuestos/Ver')
        ->where('totales.total', '401.18')
        ->where('totales.diferencia', '66.86')
        ->has('rubros', 2)
        ->where('rubros.0.nombre', 'MAMPOSTERÍA')
        ->where('rubros.0.subtotal', '281.19')
        ->where('rubros.1.nombre', 'Otros')
        ->where('rubros.1.subtotal', '119.99'));
});

test('los ítems no cambian si cambia el catálogo', function () {
    $item = Item::factory()->create(['designacion' => 'Revoque']);
    $precio = ItemPrecio::factory()->create(['preciario_version_id' => $this->version->id, 'item_id' => $item->id, 'precio_unitario' => '10']);
    $copia = PresupuestoItem::factory()->create([
        'presupuesto_id' => presupuestoDe($this->usuario)->id,
        'item_id' => $item->id,
        'designacion' => $item->designacion,
        'precio_unitario_preciario' => $precio->precio_unitario,
    ]);

    $item->update(['designacion' => 'Otro texto']);
    $precio->update(['precio_unitario' => '20']);

    expect($copia->refresh()->designacion)->toBe('Revoque')
        ->and($copia->precio_unitario_preciario)->toBe('10.0000');
});

test('duplicar copia encabezado, ítems y precios sin tocar el original', function () {
    $original = presupuestoDe($this->usuario, ['numero' => 4, 'escuela' => 'Jardín', 'localidad' => 'Gonnet']);
    PresupuestoItem::factory()->create(['presupuesto_id' => $original->id, 'cantidad' => '3', 'precio_unitario_preciario' => '12.3456']);
    app(CalculadoraPresupuesto::class)->recalcular($original);
    // La versión pasa a archivada: la copia la conserva igual.
    PreciarioVersion::factory()->create(['preciario_id' => $this->obra->id])->marcarVigente();

    $this->actingAs($this->usuario)->post(route('presupuestos.duplicar', $original))->assertSessionHas('exito');
    $copia = Presupuesto::latest('id')->firstOrFail();

    expect($copia->numero)->toBe(5)
        ->and($copia->escuela)->toBe('Copia de Jardín')
        ->and($copia->localidad)->toBe('Gonnet')
        ->and($copia->duplicado_de_id)->toBe($original->id)
        ->and($copia->preciario_version_id)->toBe($this->version->id)
        ->and($copia->total)->toBe('37.04')
        ->and($copia->items()->sole()->precio_unitario_preciario)->toBe('12.3456')
        ->and($original->refresh()->escuela)->toBe('Jardín')
        ->and($original->items()->count())->toBe(1);
});

test('eliminar es lógico y desaparece del listado y del dashboard', function () {
    $presupuesto = presupuestoDe($this->usuario);

    $this->actingAs($this->usuario)->delete(route('presupuestos.destroy', $presupuesto))
        ->assertRedirect(route('presupuestos.index'))
        ->assertSessionHas('exito');

    $this->assertSoftDeleted($presupuesto);
    $this->get(route('presupuestos.show', $presupuesto))->assertNotFound();
    $this->get(route('presupuestos.index'))->assertInertia(fn (Pagina $pagina) => $pagina->has('presupuestos.data', 0));
    $this->get(route('dashboard'))->assertInertia(fn (Pagina $pagina) => $pagina->where('presupuestos.total', 0));
});

test('busca por escuela o localidad y filtra por preciario', function () {
    $versionFondo = PreciarioVersion::factory()->vigente()->create(['preciario_id' => $this->fondo->id]);
    presupuestoDe($this->usuario, ['escuela' => 'Jardín 901', 'localidad' => 'Gonnet', 'updated_at' => now()->subDay()]);
    presupuestoDe($this->usuario, ['escuela' => 'EP 12', 'localidad' => 'Tolosa', 'preciario_version_id' => $versionFondo->id]);
    $this->actingAs($this->usuario);

    $escuelas = function (array $filtros): array {
        $respuesta = test()->get(route('presupuestos.index', $filtros));

        return array_column($respuesta->viewData('page')['props']['presupuestos']['data'], 'escuela');
    };

    expect($escuelas([]))->toBe(['EP 12', 'Jardín 901'])
        ->and($escuelas(['buscar' => 'jard']))->toBe(['Jardín 901'])
        ->and($escuelas(['buscar' => 'gonn']))->toBe(['Jardín 901'])
        ->and($escuelas(['buscar' => 'Tolosa']))->toBe(['EP 12'])
        ->and($escuelas(['preciario' => 'fondo-compensador']))->toBe(['EP 12'])
        ->and($escuelas(['preciario' => 'obra', 'buscar' => 'Tolosa']))->toBe([]);
});

test('el listado pagina conservando los filtros y el dashboard muestra los últimos 3', function () {
    foreach (range(1, 16) as $n) {
        presupuestoDe($this->usuario, ['numero' => $n, 'updated_at' => now()->subDays(20 - $n)]);
    }
    $this->actingAs($this->usuario);

    $this->get(route('presupuestos.index', ['preciario' => 'obra']))->assertInertia(fn (Pagina $pagina) => $pagina
        ->has('presupuestos.data', 15)
        ->where('presupuestos.last_page', 2)
        ->where('presupuestos.next_page_url', fn (string $url) => str_contains($url, 'preciario=obra')));

    $this->get(route('dashboard'))->assertInertia(fn (Pagina $pagina) => $pagina
        ->where('presupuestos.total', 16)
        ->has('presupuestos.ultimos', 3)
        ->where('presupuestos.ultimos.0.etiqueta', 'P-0016'));
});

test('el superadmin solo ve cuántos presupuestos tiene un contratista', function () {
    presupuestoDe($this->usuario, ['escuela' => 'Reservado']);
    $this->usuario->forceFill(['activo' => false])->save();

    $this->actingAs(User::factory()->superadmin()->create())
        ->get(route('admin.contratistas.edit', $this->usuario))
        ->assertDontSee('Reservado')
        ->assertInertia(fn (Pagina $pagina) => $pagina->where('contratista.presupuestos', 1));
});

test('escuela, localidad y fecha son obligatorias al crear y al editar', function () {
    $presupuesto = presupuestoDe($this->usuario);
    $this->actingAs($this->usuario);
    $vacios = ['escuela' => '', 'localidad' => '', 'fecha' => ''];

    $this->post(route('presupuestos.store'), $vacios + ['preciario_id' => $this->obra->id])
        ->assertSessionHasErrors(['escuela', 'localidad', 'fecha']);
    $this->put(route('presupuestos.update', $presupuesto), $vacios)
        ->assertSessionHasErrors(['escuela', 'localidad', 'fecha']);

    expect(Presupuesto::count())->toBe(1);
});

test('el superadmin también puede crear presupuestos', function () {
    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin)->get(route('presupuestos.create'))->assertOk();
    $this->post(route('presupuestos.store'), datosAlta(['preciario_id' => $this->obra->id]))
        ->assertSessionHasNoErrors();

    expect(Presupuesto::sole()->user_id)->toBe($admin->id);
});
