<?php

use App\Enums\EstadoPresupuesto;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use App\Models\Rubro;
use App\Models\User;
use App\Presupuestos\CalculadoraPresupuesto;
use App\Presupuestos\DocumentoPresupuesto;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->withoutVite();
    $this->usuario = User::factory()->create(['name' => 'Ana Pérez', 'empresa' => 'Obras Sur']);
    $this->presupuesto = Presupuesto::factory()->create(['user_id' => $this->usuario->id]);
    [$uno, $dos, $tres] = Rubro::factory()->count(3)->create()->all();

    // Tres rubros iguales: el peor caso para que la incidencia sume 100.
    $this->filas = collect([$uno, $dos, $tres])->map(fn (Rubro $rubro) => PresupuestoItem::factory()->create([
        'presupuesto_id' => $this->presupuesto->id,
        'rubro_id' => $rubro->id,
        'cantidad' => '1',
        'precio_unitario_preciario' => '100',
    ]));
    app(CalculadoraPresupuesto::class)->recalcular($this->presupuesto);
    $this->actingAs($this->usuario);
});

function ajustar(string $tipo, string $sentido, string $valor)
{
    return test()->from(route('presupuestos.vista-previa', test()->presupuesto))
        ->post(route('presupuestos.ajuste.aplicar', test()->presupuesto), compact('tipo', 'sentido', 'valor'));
}

function aprobar(?string $total = null)
{
    return test()->post(route('presupuestos.aprobar', test()->presupuesto), [
        'total' => $total ?? test()->presupuesto->refresh()->total,
    ]);
}

test('subir y bajar por porcentaje y por monto reparte todo el total', function (string $tipo, string $sentido, string $valor, string $total) {
    ajustar($tipo, $sentido, $valor)->assertSessionHasNoErrors()->assertRedirect();

    $presupuesto = $this->presupuesto->refresh();
    $suma = $presupuesto->items->reduce(fn (string $s, $i) => bcadd($s, $i->importe_final, 2), '0.00');

    expect($presupuesto->total)->toBe($total)
        ->and($suma)->toBe($total)
        ->and($presupuesto->subtotal)->toBe('300.00');
})->with([
    ['porcentaje', 'subir', '20', '360.00'],
    ['porcentaje', 'bajar', '12,5 %', '262.50'],
    ['monto', 'subir', '$ 1.000', '1300.00'],
    ['monto', 'bajar', '0,01', '299.99'],
]);

test('el ajuste nuevo reemplaza al anterior y se puede quitar', function () {
    ajustar('porcentaje', 'subir', '50');
    ajustar('porcentaje', 'subir', '10');
    expect($this->presupuesto->refresh()->total)->toBe('330.00');

    $this->delete(route('presupuestos.ajuste.quitar', $this->presupuesto))->assertRedirect();

    expect($this->presupuesto->refresh()->only('total', 'ajuste_tipo', 'ajuste_valor'))
        ->toBe(['total' => '300.00', 'ajuste_tipo' => null, 'ajuste_valor' => null]);
});

test('la prueba dice cómo quedaría y no guarda nada', function () {
    $this->getJson(route('presupuestos.ajuste.probar', [$this->presupuesto, 'tipo' => 'porcentaje', 'sentido' => 'bajar', 'valor' => '10']))
        ->assertOk()
        ->assertExactJson(['actual' => '300.00', 'nuevo' => '270.00', 'sinAjuste' => '300.00']);

    expect($this->presupuesto->refresh()->total)->toBe('300.00');
});

test('no deja un total negativo', function (string $tipo, string $valor) {
    ajustar($tipo, 'bajar', $valor)->assertSessionHasErrors(['valor' => 'El ajuste deja el total en negativo. Probá con un número más chico.']);

    expect($this->presupuesto->refresh()->ajuste_tipo)->toBeNull();
})->with([['monto', '300,01'], ['porcentaje', '101']]);

test('sin importes no hay nada que ajustar', function (string $tipo) {
    $this->presupuesto->items()->update(['cantidad' => null]);
    app(CalculadoraPresupuesto::class)->recalcular($this->presupuesto);

    ajustar($tipo, 'subir', '10')->assertSessionHasErrors('valor');

    expect($this->presupuesto->refresh()->ajuste_tipo)->toBeNull();
})->with(['porcentaje', 'monto']);

test('rechaza lo que no se entiende', function (array $datos, string $campo) {
    $this->post(route('presupuestos.ajuste.aplicar', $this->presupuesto), $datos + ['tipo' => 'porcentaje', 'sentido' => 'subir', 'valor' => '10'])
        ->assertSessionHasErrors($campo);
})->with([
    [['valor' => ''], 'valor'],
    [['valor' => 'mucho'], 'valor'],
    [['valor' => '-5'], 'valor'],
    [['sentido' => 'costado'], 'sentido'],
    [['tipo' => 'otro'], 'tipo'],
]);

test('la incidencia de los rubros suma 100 exacto', function () {
    $documento = app(DocumentoPresupuesto::class)->armar($this->presupuesto);

    expect(array_column($documento['rubros'], 'incidencia'))->toBe(['33.34', '33.33', '33.33'])
        ->and(DocumentoPresupuesto::incidencias(['1.00', '2.00', '4.00'], '7.00'))->toBe(['14.29', '28.57', '57.14'])
        ->and(DocumentoPresupuesto::incidencias(['0.00'], '0.00'))->toBe(['0.00']);
});

test('el documento muestra los precios ya ajustados', function () {
    $this->filas[0]->update(['cantidad' => '2']);
    app(CalculadoraPresupuesto::class)->recalcular($this->presupuesto);
    ajustar('porcentaje', 'subir', '10');

    $documento = app(DocumentoPresupuesto::class)->armar($this->presupuesto->refresh());
    $fila = collect($documento['rubros'])->flatMap->items->firstWhere('id', $this->filas[0]->id);

    expect($fila['precioUnitario'])->toBe('110.00')
        ->and($fila['importe'])->toBe('220.00')
        ->and($documento['total'])->toBe('440.00')
        ->and($documento['totalEnLetras'])->toBe('Son pesos cuatrocientos cuarenta con 00/100')
        ->and($documento['autor'])->toBe(['nombre' => 'Ana Pérez', 'empresa' => 'Obras Sur'])
        ->and($documento)->not->toHaveKey('ajuste');
});

test('solo el dueño ve la vista previa, ajusta y aprueba', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->get(route('presupuestos.vista-previa', $this->presupuesto))->assertForbidden();
    ajustar('porcentaje', 'subir', '10')->assertForbidden();
    aprobar()->assertForbidden();
    $this->post(route('presupuestos.reabrir', $this->presupuesto))->assertForbidden();

    expect($this->presupuesto->refresh()->only('total', 'estado'))
        ->toBe(['total' => '300.00', 'estado' => EstadoPresupuesto::Borrador]);
});

test('aprobar guarda la fecha y la ficha queda de solo lectura', function () {
    aprobar()->assertSessionHasNoErrors()->assertRedirect(route('presupuestos.vista-previa', $this->presupuesto));

    expect($this->presupuesto->refresh()->estado)->toBe(EstadoPresupuesto::Aprobado)
        ->and($this->presupuesto->aprobado_at)->not->toBeNull();

    $this->get(route('presupuestos.show', $this->presupuesto))->assertInertia(fn (AssertableInertia $p) => $p
        ->component('Presupuestos/Aprobado')
        ->where('documento.total', '300.00')
        ->has('presupuesto.aprobadoAt')
        ->missing('catalogoRubros'));
    $this->get(route('presupuestos.vista-previa', $this->presupuesto))->assertInertia(fn (AssertableInertia $p) => $p
        ->component('Presupuestos/VistaPrevia')
        ->has('presupuesto.aprobadoAt'));
});

test('no se aprueba vacío ni con un total distinto del que se vio', function () {
    aprobar('299.00')->assertSessionHasErrors('aprobar');

    $this->presupuesto->items()->delete();
    app(CalculadoraPresupuesto::class)->recalcular($this->presupuesto);
    aprobar()->assertSessionHasErrors('aprobar');

    expect($this->presupuesto->refresh()->estado)->toBe(EstadoPresupuesto::Borrador);
});

test('un aprobado no acepta ningún cambio', function (string $metodo, string $ruta, array $datos) {
    aprobar();
    $foto = fn () => [
        $this->presupuesto->refresh()->getAttributes(),
        PresupuestoItem::where('presupuesto_id', $this->presupuesto->id)->get()->toArray(),
    ];
    $antes = $foto();
    $parametros = str_contains($ruta, 'items.') && ! in_array($ruta, ['presupuestos.items.store', 'presupuestos.items.libre'], true)
        ? [$this->presupuesto, $this->filas[0]]
        : $this->presupuesto;
    $url = route($ruta, $parametros);

    // Desde la app (axios): 423 con el motivo.
    $this->json($metodo, $url, $datos)
        ->assertStatus(423)
        ->assertJsonPath('message', 'El presupuesto está aprobado. Tocá "Editar" para poder cambiarlo.');

    // Desde un formulario: vuelve con el aviso.
    $this->from(route('presupuestos.index'))->call($metodo, $url, $datos)
        ->assertRedirect(route('presupuestos.index'))
        ->assertSessionHas('error');

    expect($foto())->toBe($antes);
})->with([
    'formulario de datos' => ['GET', 'presupuestos.edit', []],
    'datos' => ['PUT', 'presupuestos.update', ['escuela' => 'Otra', 'localidad' => 'Otra', 'fecha' => '2026-10-02']],
    'buscar ítems' => ['GET', 'presupuestos.catalogo', []],
    'agregar ítem' => ['POST', 'presupuestos.items.store', ['item_id' => 1]],
    'ítem libre' => ['POST', 'presupuestos.items.libre', ['designacion' => 'x', 'unidad' => 'm2', 'modo_precio' => 'unitario_manual', 'precio_unitario_manual' => '1', 'cantidad' => '1']],
    'editar ítem' => ['PATCH', 'presupuestos.items.update', ['cantidad' => '9', 'modo_precio' => 'preciario']],
    'quitar ítem' => ['DELETE', 'presupuestos.items.destroy', []],
    'dar por revisado' => ['POST', 'presupuestos.items.revisado', []],
    'probar ajuste' => ['GET', 'presupuestos.ajuste.probar', []],
    'ajuste' => ['POST', 'presupuestos.ajuste.aplicar', ['tipo' => 'porcentaje', 'sentido' => 'subir', 'valor' => '10']],
    'quitar ajuste' => ['DELETE', 'presupuestos.ajuste.quitar', []],
    'vista previa del preciario' => ['GET', 'presupuestos.preciario.vista-previa', []],
    'cambiar preciario o precios' => ['POST', 'presupuestos.preciario.aplicar', []],
    'aprobar otra vez' => ['POST', 'presupuestos.aprobar', ['total' => '300.00']],
]);

test('editar lo vuelve a borrador y se puede cambiar de nuevo', function () {
    aprobar();

    $this->post(route('presupuestos.reabrir', $this->presupuesto))
        ->assertRedirect(route('presupuestos.show', $this->presupuesto));

    expect($this->presupuesto->refresh()->estado)->toBe(EstadoPresupuesto::Borrador)
        ->and($this->presupuesto->aprobado_at)->toBeNull();
    ajustar('porcentaje', 'subir', '10')->assertSessionHasNoErrors();
    expect($this->presupuesto->refresh()->total)->toBe('330.00');
});

test('la copia de un aprobado nace en borrador', function () {
    aprobar();

    $this->post(route('presupuestos.duplicar', $this->presupuesto))->assertRedirect();
    $copia = Presupuesto::whereKeyNot($this->presupuesto->id)->sole();

    expect($copia->estado)->toBe(EstadoPresupuesto::Borrador)
        ->and($copia->aprobado_at)->toBeNull()
        ->and($this->presupuesto->refresh()->estado)->toBe(EstadoPresupuesto::Aprobado);
});

test('el listado muestra el estado y filtra por él', function () {
    $otro = Presupuesto::factory()->create(['user_id' => $this->usuario->id]);
    aprobar();

    $ver = fn (string $estado, array $ids) => $this->get(route('presupuestos.index', ['estado' => $estado]))
        ->assertInertia(function (AssertableInertia $p) use ($ids) {
            expect(collect($p->toArray()['props']['presupuestos']['data'])->pluck('id')->sort()->values()->all())
                ->toBe($ids);
        });

    $ver('aprobado', [$this->presupuesto->id]);
    $ver('borrador', [$otro->id]);
    $ver('cualquiera', [$this->presupuesto->id, $otro->id]);
});
