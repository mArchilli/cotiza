<?php

use App\Models\User;

beforeEach(fn () => $this->withoutVite());

test('la página 404 tiene el estilo propio y está en español', function () {
    $this->get('/no-existe')
        ->assertNotFound()
        ->assertSee('Página no encontrada')
        ->assertSee('Volver al inicio');
});

test('la página 403 muestra el motivo', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden()
        ->assertSee('No tenés permiso para acceder a esta sección.');
});
