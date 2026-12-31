<?php

use Illuminate\Support\Facades\File;

// El comportamiento sin internet se prueba en el navegador; acá, que no se desenchufe.

test('los dos layouts muestran el aviso sin conexión y el del envío que no salió', function (string $layout) {
    expect(File::get(resource_path("js/Layouts/{$layout}.jsx")))
        ->toContain('<SinConexion')
        ->toContain('<EnvioFallido />');
})->with(['AuthenticatedLayout', 'GuestLayout']);

test('el manejador de envíos se enciende al arrancar la app', function () {
    expect(File::get(resource_path('js/app.jsx')))->toContain('iniciarConexion();');
});
