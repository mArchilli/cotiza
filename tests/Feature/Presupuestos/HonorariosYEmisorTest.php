<?php

use App\Enums\EstadoPresupuesto;
use App\Enums\TipoHonorarios;
use App\Exportacion\ExcelPresupuesto;
use App\Exportacion\Paleta;
use App\Models\Item;
use App\Models\ItemPrecio;
use App\Models\PreciarioVersion;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use App\Models\Rubro;
use App\Models\User;
use App\Presupuestos\CalculadoraPresupuesto;
use App\Presupuestos\DocumentoPresupuesto;
use App\Support\NumeroEnLetras;
use Inertia\Testing\AssertableInertia;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->withoutVite();
    $this->usuario = User::factory()->create(['name' => 'Ana Pérez', 'empresa' => 'Obras Sur']);
    $this->version = PreciarioVersion::factory()->create();
    $this->version->marcarVigente();
    $this->presupuesto = Presupuesto::factory()->create([
        'user_id' => $this->usuario->id,
        'preciario_version_id' => $this->version->id,
    ]);

    // Dos rubros: $ 100 y $ 200.
    $this->items = collect(['100', '200'])->map(function (string $precio) {
        $item = Item::factory()->create(['rubro_id' => Rubro::factory()]);

        return PresupuestoItem::factory()->create([
            'presupuesto_id' => $this->presupuesto->id,
            'item_id' => $item->id,
            'rubro_id' => $item->rubro_id,
            'codigo' => $item->codigo,
            'cantidad' => '1',
            'precio_unitario_preciario' => $precio,
        ]);
    });
    app(CalculadoraPresupuesto::class)->recalcular($this->presupuesto);
    $this->actingAs($this->usuario);
});

function honorarios(string $tipo, string $valor)
{
    return test()->from(route('presupuestos.vista-previa', test()->presupuesto))
        ->post(route('presupuestos.honorarios.aplicar', test()->presupuesto), compact('tipo', 'valor'));
}

function importes(): array
{
    return test()->presupuesto->refresh()->only('subtotal', 'total_obra', 'honorarios_importe', 'total');
}

function subirDiez()
{
    return test()->post(route('presupuestos.ajuste.aplicar', test()->presupuesto), [
        'tipo' => 'porcentaje', 'sentido' => 'subir', 'valor' => '10',
    ]);
}

function aprobarEste()
{
    return test()->post(route('presupuestos.aprobar', test()->presupuesto), [
        'total' => test()->presupuesto->refresh()->total,
    ]);
}

function documento(): array
{
    return app(DocumentoPresupuesto::class)->armar(test()->presupuesto->fresh());
}

function html(): string
{
    return view('pdf.presupuesto', ['documento' => documento(), 'colores' => Paleta::colores()])->render();
}

/** @return array<string, mixed> primera columna => importe de la columna F */
function pieDelExcel(): array
{
    $archivo = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($archivo, app(ExcelPresupuesto::class)->generar(documento(), '2026-10-20'));
    $hoja = IOFactory::load($archivo)->getActiveSheet();
    unlink($archivo);

    $filas = [];
    foreach (range(1, $hoja->getHighestRow()) as $fila) {
        $celda = $hoja->getCell("F{$fila}");
        // Todo como valores, nunca fórmulas.
        expect($celda->getDataType())->not->toBe('f');
        $filas[(string) $hoja->getCell("A{$fila}")->getValue()] = $celda->getValue();
    }

    return $filas;
}

test('en porcentaje y en monto, con y sin ajuste', function (bool $ajuste, string $tipo, string $valor, array $esperado) {
    if ($ajuste) {
        subirDiez();
    }

    honorarios($tipo, $valor)->assertSessionHasNoErrors()->assertRedirect();

    expect(importes())->toBe(array_combine(['subtotal', 'total_obra', 'honorarios_importe', 'total'], $esperado));
})->with([
    '% sin ajuste' => [false, 'porcentaje', '10 %', ['300.00', '300.00', '30.00', '330.00']],
    '% con ajuste' => [true, 'porcentaje', '12,5', ['300.00', '330.00', '41.25', '371.25']],
    'monto sin ajuste' => [false, 'monto', '$ 1.500', ['300.00', '300.00', '1500.00', '1800.00']],
    'monto con ajuste' => [true, 'monto', '50,25', ['300.00', '330.00', '50.25', '380.25']],
]);

test('el ajuste posterior recalcula el porcentaje y reparte solo sobre los ítems', function () {
    honorarios('porcentaje', '10');
    subirDiez();

    expect(importes())->toMatchArray(['total_obra' => '330.00', 'honorarios_importe' => '33.00', 'total' => '363.00'])
        ->and($this->presupuesto->items()->pluck('importe_final')->all())->toBe(['110.00', '220.00']);
});

test('el porcentaje se redondea a 2 decimales', function () {
    $calculadora = app(CalculadoraPresupuesto::class);

    expect($calculadora->honorarios('100.05', TipoHonorarios::Porcentaje, '10'))->toBe('10.01')
        ->and($calculadora->honorarios('99.99', TipoHonorarios::Porcentaje, '33.3333'))->toBe('33.33');
});

test('la incidencia es sobre el total de obra', function () {
    honorarios('monto', '1000');

    expect(collect(documento()['rubros'])->pluck('incidencia')->sort()->values()->all())->toBe(['33.33', '66.67']);
});

test('valida lo que se carga', function (string $tipo, string $valor, string $campo, ?string $mensaje) {
    honorarios($tipo, $valor)->assertSessionHasErrors($mensaje === null ? $campo : [$campo => $mensaje]);

    expect($this->presupuesto->refresh()->honorarios_tipo)->toBeNull();
})->with([
    ['porcentaje', '100,0001', 'valor', 'El porcentaje tiene que estar entre 0 y 100.'],
    ['porcentaje', '-1', 'valor', 'El campo valor no puede ser negativo.'],
    ['monto', '-1', 'valor', 'El campo valor no puede ser negativo.'],
    ['monto', '', 'valor', 'Escribí cuánto son los honorarios.'],
    ['monto', 'mucho', 'valor', null],
    ['monto', '1,001', 'valor', null],
    ['otro', '10', 'tipo', null],
]);

test('acepta 0 y 100 por ciento', function (string $valor, string $total) {
    honorarios('porcentaje', $valor)->assertSessionHasNoErrors();

    expect(importes()['total'])->toBe($total);
})->with([['0', '300.00'], ['100', '600.00']]);

test('la prueba no guarda nada', function () {
    $this->getJson(route('presupuestos.honorarios.probar', [$this->presupuesto, 'tipo' => 'porcentaje', 'valor' => '10']))
        ->assertOk()
        ->assertExactJson(['totalObra' => '300.00', 'honorarios' => '30.00', 'total' => '330.00']);

    expect($this->presupuesto->refresh()->total)->toBe('300.00');
});

test('se pueden quitar', function () {
    honorarios('porcentaje', '10');
    $this->delete(route('presupuestos.honorarios.quitar', $this->presupuesto))->assertRedirect();

    expect(importes())->toMatchArray(['honorarios_importe' => '0.00', 'total' => '300.00'])
        ->and($this->presupuesto->honorarios_tipo)->toBeNull()
        ->and($this->presupuesto->honorarios_valor)->toBeNull();
});

test('el ajuste informa el total general, con y sin él', function () {
    honorarios('porcentaje', '10');

    $this->getJson(route('presupuestos.ajuste.probar', [$this->presupuesto, 'tipo' => 'porcentaje', 'sentido' => 'subir', 'valor' => '10']))
        ->assertExactJson(['actual' => '330.00', 'nuevo' => '363.00', 'sinAjuste' => '330.00']);
});

test('cambiar de preciario recalcula el porcentaje y no el monto', function (string $tipo, string $valor, string $importe, string $total) {
    $otra = PreciarioVersion::factory()->create();
    $otra->marcarVigente();
    foreach ($this->items as $i => $fila) {
        ItemPrecio::factory()->create([
            'item_id' => $fila->item_id,
            'preciario_version_id' => $otra->id,
            'precio_unitario' => ['200', '400'][$i],
        ]);
    }
    honorarios($tipo, $valor);
    $destino = ['preciario_id' => $otra->preciario_id];

    $this->getJson(route('presupuestos.preciario.vista-previa', [$this->presupuesto, ...$destino]))
        ->assertOk()->assertJsonPath('despues.total', $total);
    $this->post(route('presupuestos.preciario.aplicar', $this->presupuesto), [...$destino, 'version_id' => $otra->id])
        ->assertSessionHasNoErrors();

    expect(importes())->toMatchArray(['total_obra' => '600.00', 'honorarios_importe' => $importe, 'total' => $total]);
})->with([['porcentaje', '10', '60.00', '660.00'], ['monto', '30', '30.00', '630.00']]);

test('el editor de ítems recalcula el porcentaje', function () {
    honorarios('porcentaje', '10');

    $this->patchJson(route('presupuestos.items.update', [$this->presupuesto, $this->items[0]]), ['cantidad' => '2', 'modo_precio' => 'preciario'])
        ->assertOk()
        ->assertJsonPath('totales.totalObra', '400.00')
        ->assertJsonPath('totales.honorarios', '40.00')
        ->assertJsonPath('totales.total', '440.00');
});

test('duplicar copia los honorarios', function () {
    honorarios('porcentaje', '10');
    aprobarEste();

    $this->post(route('presupuestos.duplicar', $this->presupuesto))->assertRedirect();
    $copia = Presupuesto::latest('id')->first();

    expect($copia->only('total_obra', 'honorarios_valor', 'honorarios_importe', 'total', 'emisor_nombre', 'emisor_empresa'))->toBe([
        'total_obra' => '300.00', 'honorarios_valor' => '10.0000', 'honorarios_importe' => '30.00', 'total' => '330.00',
        'emisor_nombre' => null, 'emisor_empresa' => null,
    ]);
});

test('un aprobado no deja cambiarlos', function (string $metodo, string $ruta) {
    honorarios('porcentaje', '10');
    aprobarEste();

    $this->json($metodo, route($ruta, $this->presupuesto), ['tipo' => 'monto', 'valor' => '5'])->assertStatus(423);

    expect(importes()['total'])->toBe('330.00');
})->with([
    ['GET', 'presupuestos.honorarios.probar'],
    ['POST', 'presupuestos.honorarios.aplicar'],
    ['DELETE', 'presupuestos.honorarios.quitar'],
]);

test('solo el dueño los toca', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    honorarios('porcentaje', '10')->assertForbidden();
});

test('la vista previa manda los honorarios cargados', function () {
    honorarios('porcentaje', '10');

    $this->get(route('presupuestos.vista-previa', $this->presupuesto))->assertInertia(fn (AssertableInertia $p) => $p
        ->where('honorarios', ['tipo' => 'porcentaje', 'valor' => '10.0000'])
        ->where('documento.totalObra', '300.00')
        ->where('documento.total', '330.00'));
});

test('documento, PDF y Excel con honorarios', function (string $tipo, string $valor, string $rotulo, string $importe) {
    honorarios($tipo, $valor);
    $documento = documento();
    $total = $documento['total'];

    expect($documento['totalObra'])->toBe('300.00')
        ->and($documento['honorarios']['importe'])->toBe($importe)
        ->and($documento['totalEnLetras'])->toBe(NumeroEnLetras::pesos($total))
        ->and(html())->toContain('Total de obra', "{$rotulo}</td>", 'Total general', '% del total de obra', $documento['totalEnLetras']);

    expect(pieDelExcel())->toMatchArray([
        'Total de obra' => 300.0,
        $rotulo => (float) $importe,
        'Total general' => (float) $total,
    ])->toHaveKey($documento['totalEnLetras']);
})->with([
    ['porcentaje', '12,5', 'Honorarios del representante técnico (12,5 %)', '37.50'],
    ['monto', '1000', 'Honorarios del representante técnico', '1000.00'],
]);

test('sin honorarios, o en cero, el documento queda como antes', function (?string $valor) {
    if ($valor !== null) {
        honorarios('porcentaje', $valor);
    }

    expect(documento()['honorarios'])->toBeNull()
        ->and(html())->toContain('<td>Total</td>')
        ->not->toContain('Total de obra', 'Total general', 'Honorarios', 'del total de obra');
    expect(pieDelExcel())->toHaveKey('Total')
        ->not->toHaveKey('Total de obra')
        ->not->toHaveKey('Total general');
})->with([null, '0']);

test('aprobar guarda el emisor y cambiar la cuenta no altera lo aprobado', function () {
    $this->usuario->forceFill(['color_pdf' => '#8F3D28'])->save();
    aprobarEste();

    expect($this->presupuesto->fresh()->only('emisor_empresa', 'emisor_nombre', 'emisor_color'))
        ->toBe(['emisor_empresa' => 'Obras Sur', 'emisor_nombre' => 'Ana Pérez', 'emisor_color' => '#8F3D28']);
    $antes = html();

    $this->usuario->forceFill(['empresa' => 'Otra SA', 'name' => 'Otro Nombre', 'color_pdf' => '#32572B'])->save();

    expect(documento())->emisor->toBe('Obras Sur')->emisorPersona->toBe('Ana Pérez')
        ->and(documento()['colores']['principal'])->toBe('#8F3D28')
        ->and(html())->toBe($antes);
    expect(pieDelExcel())->toHaveKeys(['Obras Sur', 'Ana Pérez']);

    // Al volver a borrador se borran y se toman los actuales.
    $this->post(route('presupuestos.reabrir', $this->presupuesto));

    expect($this->presupuesto->fresh()->only('emisor_empresa', 'emisor_nombre', 'emisor_color'))
        ->toBe(['emisor_empresa' => null, 'emisor_nombre' => null, 'emisor_color' => null])
        ->and(documento())->emisor->toBe('Otra SA')->emisorPersona->toBe('Otro Nombre')
        ->and(documento()['colores']['principal'])->toBe('#32572B');
});

test('aprobado sin empresa ni color, sigue así aunque después se carguen', function () {
    $this->usuario->update(['empresa' => null]);
    aprobarEste();
    $this->usuario->forceFill(['empresa' => 'Nueva SA', 'color_pdf' => '#32572B'])->save();

    expect($this->presupuesto->fresh()->estado)->toBe(EstadoPresupuesto::Aprobado)
        ->and(documento())->emisor->toBe('Ana Pérez')->emisorPersona->toBeNull()
        ->and(documento()['colores']['principal'])->toBe(Paleta::colores()['marca']);
});
