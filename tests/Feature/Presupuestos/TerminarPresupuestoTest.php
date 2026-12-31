<?php

use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->usuario = User::factory()->create();
    $this->presupuesto = Presupuesto::factory()->create(['user_id' => $this->usuario->id, 'total' => '1234.50']);
    $this->fila = PresupuestoItem::factory()->create(['presupuesto_id' => $this->presupuesto->id, 'revisar_precio' => true]);
});

test('"Está bien así" solo apaga el aviso', function () {
    $antes = $this->fila->refresh()->only('cantidad', 'modo_precio', 'precio_unitario_preciario', 'precio_unitario_manual');

    $this->actingAs($this->usuario)
        ->postJson(route('presupuestos.items.revisado', [$this->presupuesto, $this->fila]))
        ->assertOk()
        ->assertJsonPath('rubros.0.items.0.revisarPrecio', false);

    expect($this->fila->refresh()->revisar_precio)->toBeFalse()
        ->and($this->fila->only(array_keys($antes)))->toBe($antes);
});

test('otro usuario no puede dar por revisado un ítem', function () {
    $this->actingAs(User::factory()->superadmin()->create())
        ->postJson(route('presupuestos.items.revisado', [$this->presupuesto, $this->fila]))
        ->assertForbidden();

    expect($this->fila->refresh()->revisar_precio)->toBeTrue();
});

test('no se puede dar por revisado un ítem de otro presupuesto', function () {
    $ajeno = PresupuestoItem::factory()->create(['revisar_precio' => true]);

    $this->actingAs($this->usuario)
        ->postJson(route('presupuestos.items.revisado', [$this->presupuesto, $ajeno]))
        ->assertNotFound();

    expect($ajeno->refresh()->revisar_precio)->toBeTrue();
});

test('la vista previa muestra datos y total, solo al dueño', function () {
    $this->withoutVite();
    $ruta = route('presupuestos.vista-previa', $this->presupuesto);

    $this->get($ruta)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get($ruta)->assertForbidden();
    $this->actingAs(User::factory()->superadmin()->create())->get($ruta)->assertForbidden();

    $this->actingAs($this->usuario)->get($ruta)->assertOk()->assertInertia(fn (AssertableInertia $p) => $p
        ->component('Presupuestos/VistaPrevia')
        ->where('documento.escuela', $this->presupuesto->escuela)
        ->where('documento.total', '1234.50'));
});
