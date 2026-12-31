<?php

use App\Enums\EstadoPresupuesto;
use App\Enums\ModoPrecio;
use App\Enums\ModoPresupuesto;
use App\Exportacion\Paleta;
use App\Models\Preciario;
use App\Models\PreciarioVersion;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use App\Models\User;
use App\Presupuestos\DocumentoPresupuesto;
use App\Support\Formato;
use Database\Seeders\PreciarioSeeder;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Pagina;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->seed(PreciarioSeeder::class);
    $this->withoutVite();
    $this->obra = Preciario::where('slug', 'obra')->firstOrFail();
    $this->version = PreciarioVersion::factory()->vigente()->create(['preciario_id' => $this->obra->id]);
    $this->usuario = User::factory()->create(['name' => 'Ana Pérez', 'empresa' => 'Obras Sur']);
    $this->actingAs($this->usuario);
});

function aMano(array $datos = []): Presupuesto
{
    test()->post(route('presupuestos.store'), $datos + [
        'modo' => 'manual', 'escuela' => 'EP 7', 'localidad' => 'Azul', 'fecha' => '2026-10-01',
    ])->assertSessionHasNoErrors();

    return Presupuesto::latest('id')->firstOrFail();
}

function conPreciario(): Presupuesto
{
    return Presupuesto::factory()->create(['user_id' => test()->usuario->id, 'preciario_version_id' => test()->version->id]);
}

function cargarItem(Presupuesto $p, string $nombre, string $cantidad = '1', string $precio = '100', string $unidad = 'u')
{
    return test()->postJson(route('presupuestos.items.manual', $p), [
        'designacion' => $nombre, 'unidad' => $unidad, 'cantidad' => $cantidad, 'total_manual' => $precio,
    ]);
}

/** Tres ítems que suman 1.000. */
function conTresItems(): Presupuesto
{
    $p = aMano();
    cargarItem($p, 'Pintura', '3', '100', 'm2')->assertOk();
    cargarItem($p, 'Flete', '1', '300', 'gl')->assertOk();
    cargarItem($p, 'Revoque', '7', '600', 'm2')->assertOk();

    return $p->fresh();
}

function nombres(Presupuesto $p): array
{
    return $p->items()->pluck('designacion')->all();
}

test('se crea sin preciario, aunque no haya ninguno vigente', function () {
    $this->version->delete();

    $p = aMano(['direccion_establecimiento' => 'Calle 1', 'plazo_obra' => '30 días']);

    expect($p->modo)->toBe(ModoPresupuesto::Manual)
        ->and($p->preciario_id)->toBeNull()
        ->and($p->preciario_version_id)->toBeNull()
        ->and($p->plazo_obra)->toBe('30 días');

    $this->get(route('presupuestos.show', $p))->assertOk()->assertInertia(fn (Pagina $pagina) => $pagina
        ->component('Presupuestos/VerManual')->has('unidades')->where('totales.total', '0.00'));
});

test('si manda preciario a mano, se ignora; con preciario sigue siendo obligatorio', function () {
    expect(aMano(['preciario_id' => $this->obra->id])->preciario_id)->toBeNull();

    $datos = ['escuela' => 'EP', 'localidad' => 'Azul', 'fecha' => '2026-10-01'];
    $this->post(route('presupuestos.store'), $datos + ['modo' => 'preciario'])->assertSessionHasErrors('preciario_id');
    $this->post(route('presupuestos.store'), $datos)->assertSessionHasErrors('preciario_id');
    $this->post(route('presupuestos.store'), $datos + ['modo' => 'otro'])->assertSessionHasErrors('modo');
});

test('los que ya existen quedan con preciario y siguen funcionando', function () {
    $p = conPreciario()->fresh();

    expect($p->modo)->toBe(ModoPresupuesto::Preciario);
    $this->get(route('presupuestos.show', $p))->assertInertia(fn (Pagina $pagina) => $pagina->component('Presupuestos/Ver'));
});

test('editar los datos no cambia el modo', function () {
    $p = aMano();

    $this->put(route('presupuestos.update', $p), [
        'escuela' => 'Otra', 'localidad' => 'Azul', 'fecha' => '2026-10-01',
        'modo' => 'preciario', 'preciario_id' => $this->obra->id,
    ])->assertSessionHasNoErrors();

    expect($p->fresh())->escuela->toBe('Otra')->modo->toBe(ModoPresupuesto::Manual)->preciario_id->toBeNull();
    $this->get(route('presupuestos.edit', $p))->assertOk()
        ->assertInertia(fn (Pagina $pagina) => $pagina->where('presupuesto.preciario', null));
});

test('agrega un ítem con números a la argentina y calcula el precio por unidad', function () {
    $p = aMano();

    cargarItem($p, 'Pintura látex', '2,5', '1.234,56', 'M2')
        ->assertOk()
        ->assertJsonPath('totales.total', '1234.56')
        ->assertJsonPath('rubros.0.items.0.precioUnidad', '493.82')
        ->assertJsonPath('rubros.0.items.0.unidad', 'm2');

    expect($p->items()->sole())
        ->item_id->toBeNull()
        ->rubro_id->toBeNull()
        ->codigo->toBeNull()
        ->modo_precio->toBe(ModoPrecio::TotalManual)
        ->cantidad->toBe('2.5000')
        ->total_manual->toBe('1234.56')
        ->importe_final->toBe('1234.56');
});

test('acepta cualquier unidad escrita y un precio en cero', function () {
    cargarItem(aMano(), 'Algo', '1', '0', 'bolsón')->assertOk()->assertJsonPath('rubros.0.items.0.unidad', 'bolsón');
});

test('valida los cuatro campos, con mensajes en español', function (array $cambios, string $campo, string $mensaje) {
    $datos = $cambios + ['designacion' => 'Algo', 'unidad' => 'u', 'cantidad' => '1', 'total_manual' => '10'];

    $this->postJson(route('presupuestos.items.manual', aMano()), $datos)
        ->assertStatus(422)
        ->assertJsonPath("errors.{$campo}.0", $mensaje);

    expect(PresupuestoItem::count())->toBe(0);
})->with([
    'sin nombre' => [['designacion' => ''], 'designacion', 'Falta el nombre del ítem.'],
    'sin unidad' => [['unidad' => '  '], 'unidad', 'Falta la unidad. Por ejemplo: m2, u o gl.'],
    'sin cantidad' => [['cantidad' => ''], 'cantidad', 'Falta la cantidad.'],
    'cantidad cero' => [['cantidad' => '0,00'], 'cantidad', 'La cantidad tiene que ser mayor que 0.'],
    'cantidad negativa' => [['cantidad' => '-2'], 'cantidad', 'El campo cantidad no puede ser negativo.'],
    'cantidad con 5 decimales' => [['cantidad' => '1,00001'], 'cantidad', 'El campo cantidad admite hasta 4 decimales.'],
    'cantidad con letras' => [['cantidad' => 'dos'], 'cantidad', 'Escribí un número válido en cantidad, por ejemplo 1.234,56.'],
    'sin precio' => [['total_manual' => ''], 'total_manual', 'Falta el precio total del ítem.'],
    'precio negativo' => [['total_manual' => '-1'], 'total_manual', 'El campo precio total no puede ser negativo.'],
    'precio con 3 decimales' => [['total_manual' => '1,005'], 'total_manual', 'El campo precio total admite hasta 2 decimales.'],
]);

test('edita solo lo que cambió y recalcula', function () {
    $p = conTresItems();
    $fila = $p->items()->first();
    $url = route('presupuestos.items.manual.update', [$p, $fila]);

    $this->patchJson($url, ['total_manual' => '250,50'])->assertOk()->assertJsonPath('totales.total', '1150.50');
    $this->patchJson($url, ['designacion' => 'Pintura blanca', 'unidad' => 'ml', 'cantidad' => '2'])->assertOk();

    expect($fila->fresh())
        ->designacion->toBe('Pintura blanca')
        ->unidad->toBe('ml')
        ->cantidad->toBe('2.0000')
        ->total_manual->toBe('250.50');

    $this->patchJson($url, ['designacion' => ''])->assertStatus(422);
    $this->patchJson($url, ['cantidad' => '0'])->assertStatus(422);
});

test('mueve a una posición y repetirlo no la mueve de nuevo', function () {
    $p = conTresItems();
    $url = route('presupuestos.items.posicion', [$p, $p->items()->get()->last()]);

    $this->patchJson($url, ['posicion' => 1])->assertOk();
    $this->patchJson($url, ['posicion' => 1])->assertOk();
    expect(nombres($p))->toBe(['Revoque', 'Pintura', 'Flete']);

    // Más allá del final, queda última.
    $this->patchJson($url, ['posicion' => 99])->assertOk();
    expect(nombres($p))->toBe(['Pintura', 'Flete', 'Revoque'])
        ->and($p->items()->pluck('orden')->all())->toBe([1, 2, 3]);

    $this->patchJson($url, ['posicion' => 0])->assertStatus(422);
});

test('quita un ítem y los demás conservan el orden', function () {
    $p = conTresItems();

    $this->deleteJson(route('presupuestos.items.destroy', [$p, $p->items()->get()[1]]))
        ->assertOk()->assertJsonPath('totales.total', '700.00');

    expect(nombres($p))->toBe(['Pintura', 'Revoque']);
});

test('repetir "Agregar ítem" con la misma clave crea uno solo', function () {
    $p = aMano();
    $clave = ['Idempotency-Key' => (string) Str::uuid()];
    $datos = ['designacion' => 'Flete', 'unidad' => 'gl', 'cantidad' => '1', 'total_manual' => '10'];

    $primera = $this->postJson(route('presupuestos.items.manual', $p), $datos, $clave)->assertOk();
    $this->postJson(route('presupuestos.items.manual', $p), $datos, $clave)
        ->assertOk()->assertJsonPath('fila', $primera->json('fila'))->assertJsonPath('totales.total', '10.00');

    expect(PresupuestoItem::count())->toBe(1);
});

test('el ajuste se reparte sobre los precios finales y los honorarios van encima', function (array $ajuste, array $honorarios, string $obra, string $total) {
    $p = conTresItems();

    $this->post(route('presupuestos.ajuste.aplicar', $p), $ajuste)->assertSessionHasNoErrors();
    $this->post(route('presupuestos.honorarios.aplicar', $p), $honorarios)->assertSessionHasNoErrors();

    $p->refresh();
    expect($p)->subtotal->toBe('1000.00')->total_obra->toBe($obra)->total->toBe($total);

    $documento = app(DocumentoPresupuesto::class)->armar($p);
    $suma = array_reduce($documento['items'], fn ($s, $i) => bcadd($s, $i['importe'], 2), '0');
    expect($suma)->toBe($obra);

    // Precio unitario mostrado = importe final / cantidad.
    foreach ($documento['items'] as $item) {
        expect($item['precioUnitario'])->toBe(bcadd(bcdiv($item['importe'], $item['cantidad'], 6), '0.005', 2));
    }
})->with([
    'porcentaje y porcentaje' => [['tipo' => 'porcentaje', 'valor' => '10', 'sentido' => 'subir'], ['tipo' => 'porcentaje', 'valor' => '12,5'], '1100.00', '1237.50'],
    'monto y monto' => [['tipo' => 'monto', 'valor' => '100', 'sentido' => 'bajar'], ['tipo' => 'monto', 'valor' => '150'], '900.00', '1050.00'],
]);

test('las rutas del catálogo y del preciario rechazan un presupuesto a mano', function () {
    $p = conTresItems();
    $fila = $p->items()->first();
    $mensaje = 'Este presupuesto está cargado a mano: no usa preciario.';
    $destino = ['preciario_id' => $this->obra->id, 'version_id' => $this->version->id];

    $this->getJson(route('presupuestos.catalogo', [$p, 'q' => 'pintura']))->assertStatus(422)->assertJsonPath('message', $mensaje);
    $this->getJson(route('presupuestos.preciario.vista-previa', [$p, 'preciario_id' => $this->obra->id]))
        ->assertStatus(422)->assertJsonPath('message', $mensaje);
    // Cambiar de preciario y actualizar precios usan la misma ruta.
    $this->from(route('presupuestos.show', $p))->post(route('presupuestos.preciario.aplicar', $p), $destino)
        ->assertRedirect(route('presupuestos.show', $p))->assertSessionHas('error', $mensaje);
    $this->postJson(route('presupuestos.items.store', $p), ['item_id' => 1])->assertStatus(422);
    $this->postJson(route('presupuestos.items.libre', $p), [])->assertStatus(422);
    $this->patchJson(route('presupuestos.items.update', [$p, $fila]), ['modo_precio' => 'unitario_manual'])->assertStatus(422);
    $this->postJson(route('presupuestos.items.revisado', [$p, $fila]))->assertStatus(422);

    expect($p->fresh()->preciario_id)->toBeNull()->and($p->items()->count())->toBe(3);
});

test('las rutas de carga a mano rechazan un presupuesto con preciario', function () {
    $p = conPreciario();

    cargarItem($p, 'Algo')->assertStatus(422)
        ->assertJsonPath('message', 'Este presupuesto usa un preciario: sus ítems se cargan de otra forma.');
});

test('otro usuario, superadmin incluido, recibe 403', function () {
    $p = conTresItems();
    $fila = $p->items()->first();
    $this->actingAs(User::factory()->superadmin()->create());

    $this->get(route('presupuestos.show', $p))->assertForbidden();
    cargarItem($p, 'Algo')->assertForbidden();
    $this->patchJson(route('presupuestos.items.manual.update', [$p, $fila]), ['cantidad' => '2'])->assertForbidden();
    $this->patchJson(route('presupuestos.items.posicion', [$p, $fila]), ['posicion' => 2])->assertForbidden();
    $this->deleteJson(route('presupuestos.items.destroy', [$p, $fila]))->assertForbidden();
    $this->getJson(route('presupuestos.catalogo', [$p, 'q' => 'algo']))->assertForbidden();
    $this->post(route('presupuestos.duplicar', $p))->assertForbidden();
});

test('un aprobado a mano no se puede cambiar', function () {
    $p = conTresItems();
    $this->post(route('presupuestos.aprobar', $p), ['total' => $p->total])->assertSessionHasNoErrors();

    cargarItem($p, 'Tarde')->assertStatus(423);
    $this->patchJson(route('presupuestos.items.posicion', [$p, $p->items()->first()]), ['posicion' => 2])->assertStatus(423);
    $this->get(route('presupuestos.show', $p))->assertInertia(fn (Pagina $pagina) => $pagina->component('Presupuestos/Aprobado'));
});

test('el documento y el PDF son una tabla simple, sin rubros ni preciario', function () {
    $documento = app(DocumentoPresupuesto::class)->armar(conTresItems());

    expect($documento['manual'])->toBeTrue()
        ->and($documento['rubros'])->toBe([])
        ->and($documento['preciario'])->toBeNull()
        ->and($documento['mesBase'])->toBeNull()
        ->and(array_column($documento['items'], 'numero'))->toBe([1, 2, 3])
        ->and($documento['total'])->toBe('1000.00');

    $html = view('pdf.presupuesto', ['documento' => $documento, 'colores' => Paleta::colores()])->render();

    expect($html)->toContain('N°', 'Descripción', 'Pintura', 'Flete', 'Revoque', Formato::pesos('1000.00'), Formato::pesos('33.33'))
        ->not->toContain('Precios:', 'mes base', 'Subtotal del rubro', '% del total', 'Código', 'Otros');
});

test('PDF y Excel de un aprobado a mano', function () {
    $p = conTresItems();
    $this->post(route('presupuestos.honorarios.aplicar', $p), ['tipo' => 'porcentaje', 'valor' => '10']);
    $p->forceFill(['estado' => EstadoPresupuesto::Aprobado, 'aprobado_at' => now()])->save();

    expect($this->get(route('presupuestos.pdf', $p))->assertOk()->getContent())->toStartWith('%PDF');

    $archivo = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($archivo, $this->get(route('presupuestos.excel', $p))->assertOk()->getContent());
    $filas = IOFactory::load($archivo)->getSheetByName('Presupuesto')->toArray(formatData: false);
    unlink($archivo);
    $columnaA = array_column($filas, 0);

    $titulos = array_search('N°', $columnaA, true);
    expect($titulos)->not->toBeFalse()
        ->and($filas[$titulos])->toBe(['N°', 'Descripción', 'Unidad', 'Cantidad', 'Precio unitario', 'Importe'])
        ->and($filas[$titulos + 1])->toEqual([1, 'Pintura', 'm2', 3, 33.33, 100])
        ->and($filas[$titulos + 3])->toEqual([3, 'Revoque', 'm2', 7, 85.71, 600])
        ->and($columnaA)->not->toContain('Preciario', 'Mes base', 'Otros')
        ->and(array_column($filas, 1))->not->toContain('Subtotal del rubro');

    // Los totales van dos veces: el resumen de arriba y el bloque del final.
    $generales = array_values(array_filter($filas, fn (array $f) => $f[0] === 'Total general'));
    expect(array_column($generales, 5))->toEqual([1100, 1100]);
});

test('duplicar conserva el modo y los ítems', function () {
    $original = conTresItems();

    $this->post(route('presupuestos.duplicar', $original))->assertSessionHasNoErrors();
    $copia = Presupuesto::latest('id')->firstOrFail();

    expect($copia->id)->not->toBe($original->id)
        ->and($copia->modo)->toBe(ModoPresupuesto::Manual)
        ->and($copia->preciario_id)->toBeNull()
        ->and($copia->total)->toBe('1000.00')
        ->and(nombres($copia))->toBe(['Pintura', 'Flete', 'Revoque']);
});

test('el listado marca los cargados a mano y los filtra', function () {
    aMano(['escuela' => 'A mano 1']);
    conPreciario()->update(['escuela' => 'Con lista']);

    $this->get(route('presupuestos.index', ['preciario' => 'a-mano']))->assertInertia(fn (Pagina $pagina) => $pagina
        ->has('presupuestos.data', 1)
        ->where('presupuestos.data.0.manual', true)
        ->where('presupuestos.data.0.preciario', null)
        ->where('filtros.preciario', 'a-mano'));

    $this->get(route('presupuestos.index', ['preciario' => 'obra']))->assertInertia(fn (Pagina $pagina) => $pagina
        ->has('presupuestos.data', 1)
        ->where('presupuestos.data.0.manual', false));

    $this->get(route('presupuestos.index'))->assertInertia(fn (Pagina $pagina) => $pagina->has('presupuestos.data', 2));
});
