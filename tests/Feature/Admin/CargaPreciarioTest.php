<?php

use App\Enums\EstadoImportacion;
use App\Enums\EstadoVersion;
use App\Models\Importacion;
use App\Models\Item;
use App\Models\ItemPrecio;
use App\Models\Preciario;
use App\Models\PreciarioVersion;
use App\Models\User;
use Database\Seeders\PreciarioSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Pagina;
use Tests\Support\Planillas;

beforeEach(function () {
    $this->seed(PreciarioSeeder::class);
    $this->withoutVite();
    Storage::fake('local');
    $this->obra = Preciario::where('slug', 'obra')->firstOrFail();
    $this->fondo = Preciario::where('slug', 'fondo-compensador')->firstOrFail();
    $this->admin = User::factory()->superadmin()->create();
});

afterEach(fn () => Planillas::borrarTemporales());

const CATALOGO_INICIAL = [
    ['12', null, 'SANITARIA'],
    ['12.3', null, 'Artefactos'],
    [null, '53', 'Lavatorio', 'u', 10],
    [null, '54', 'Depósito de inodoro', 'u', 20],
    [null, '55', 'Piletón', 'u', 30],
];

// El 55 trae el texto del 54 (conflicto con sugerencia) y el 53 tiene precio 0.
const CATALOGO_CORRIDO = [
    ['12', null, 'SANITARIA'],
    ['12.3', null, 'Artefactos'],
    [null, '53', 'Lavatorio', 'u', 0],
    [null, '55', 'Depósito de inodoro', 'u', 25],
];

function planillaSubida(array $datos, string $hoja = 'PRESUPUESTO BASE', string $nombre = 'obra.xlsx'): UploadedFile
{
    return new UploadedFile(Planillas::xlsx(Planillas::filas($datos), $hoja), $nombre, test: true);
}

/** Sube un archivo como superadmin y elige hoja y mes base. */
function cargar(Preciario $preciario, array $datos, string $hoja = 'PRESUPUESTO BASE'): Importacion
{
    test()->actingAs(test()->admin)
        ->post(route('admin.importaciones.store'), ['preciario_id' => $preciario->id, 'archivo' => planillaSubida($datos, $hoja)])
        ->assertSessionHasNoErrors();

    $importacion = Importacion::latest('id')->firstOrFail();

    test()->patch(route('admin.importaciones.guardar-configuracion', $importacion), ['hoja' => $hoja, 'mes_base' => '2026-09'])
        ->assertRedirect(route('admin.importaciones.show', $importacion));

    return $importacion->refresh();
}

function decidir(Importacion $importacion, array $decisiones): void
{
    test()->patch(
        route('admin.importaciones.decisiones', $importacion),
        $decisiones + ['conflictos' => [], 'cambios' => [], 'rubros' => [], 'repetidos' => []],
    )->assertSessionHasNoErrors();
}

function confirmar(Importacion $importacion, bool $vigente = true)
{
    return test()->post(route('admin.importaciones.confirmar', $importacion), ['vigente' => $vigente]);
}

test('un contratista recibe 403 en todas las rutas nuevas', function () {
    $importacion = cargar($this->obra, CATALOGO_INICIAL);
    confirmar($importacion, false);
    $version = PreciarioVersion::sole();

    $this->actingAs(User::factory()->create());

    $rutas = [
        ['get', route('admin.preciarios')],
        ['post', route('admin.versiones.vigente', $version)],
        ['delete', route('admin.versiones.eliminar', $version)],
        ['get', route('admin.importaciones.create')],
        ['post', route('admin.importaciones.store')],
        ['get', route('admin.importaciones.configurar', $importacion)],
        ['patch', route('admin.importaciones.guardar-configuracion', $importacion)],
        ['get', route('admin.importaciones.show', $importacion)],
        ['patch', route('admin.importaciones.decisiones', $importacion)],
        ['post', route('admin.importaciones.confirmar', $importacion)],
        ['delete', route('admin.importaciones.descartar', $importacion)],
    ];

    foreach ($rutas as [$metodo, $url]) {
        $this->{$metodo}($url)->assertForbidden();
    }

    expect($version->refresh()->estado)->toBe(EstadoVersion::Borrador);
});

test('rechaza un archivo de otro tipo, muy grande o dañado', function (Closure $archivo) {
    $this->actingAs($this->admin)
        ->post(route('admin.importaciones.store'), ['preciario_id' => $this->obra->id, 'archivo' => $archivo()])
        ->assertSessionHasErrors('archivo');

    expect(Importacion::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'tipo' => [fn () => UploadedFile::fake()->create('lista.pdf', 10)],
    'tamaño' => [fn () => UploadedFile::fake()->create('obra.xlsx', 10241)],
    'xlsx inválido' => [fn () => UploadedFile::fake()->createWithContent('obra.xlsx', 'esto no es un Excel')],
    'csv binario' => [fn () => UploadedFile::fake()->createWithContent('obra.csv', "a;b\0c")],
]);

test('guarda el archivo con un nombre aleatorio y preselecciona la hoja configurada', function () {
    $this->actingAs($this->admin)->post(route('admin.importaciones.store'), [
        'preciario_id' => $this->obra->id,
        'archivo' => planillaSubida(CATALOGO_INICIAL),
    ]);

    $importacion = Importacion::sole();

    expect($importacion->archivo)->toMatch('#^importaciones/[A-Za-z0-9]{40}\.xlsx$#')
        ->and($importacion->nombre_original)->toBe('obra.xlsx');
    Storage::disk('local')->assertExists($importacion->archivo);

    $this->get(route('admin.importaciones.configurar', $importacion))->assertInertia(fn (Pagina $pagina) => $pagina
        ->component('Admin/Importaciones/Configurar')
        ->where('hojas', ['PRESUPUESTO BASE', 'DATOS'])
        ->where('hoja', 'PRESUPUESTO BASE')
        ->where('mesBase', '2026-09'));
});

test('rechaza una hoja que el archivo no tiene', function () {
    $this->actingAs($this->admin)->post(route('admin.importaciones.store'), [
        'preciario_id' => $this->obra->id,
        'archivo' => planillaSubida(CATALOGO_INICIAL),
    ]);

    $this->patch(route('admin.importaciones.guardar-configuracion', Importacion::sole()), ['hoja' => 'NADA', 'mes_base' => '2026-09'])
        ->assertSessionHasErrors('hoja');

    expect(Importacion::sole()->mes_base)->toBeNull();
});

test('flujo completo: subir, ver la vista previa, decidir y confirmar como vigente', function () {
    confirmar(cargar($this->obra, CATALOGO_INICIAL));
    $primera = PreciarioVersion::sole();

    $importacion = cargar($this->obra, CATALOGO_CORRIDO);

    $this->get(route('admin.importaciones.show', $importacion))->assertInertia(fn (Pagina $pagina) => $pagina
        ->component('Admin/Importaciones/VistaPrevia')
        ->where('vista.resumen.partidas', 2)
        ->has('vista.conflictos', 1)
        ->where('vista.conflictos.0.codigo', '12.3.55')
        ->where('vista.conflictos.0.sugerido', '12.3.54')
        ->has('vista.preciosCero', 1)
        ->where('vista.preciosCero.0.codigo', '12.3.53')
        ->where('vista.motivo', 'Falta decidir 1 conflicto.'));

    $fila = 9; // Fila de la planilla que trae el 55.
    decidir($importacion, ['conflictos' => [$fila => 'sugerido']]);

    // La decisión queda guardada para retomar.
    $this->get(route('admin.importaciones.show', $importacion))->assertInertia(fn (Pagina $pagina) => $pagina
        ->where("decisiones.conflictos.{$fila}", 'sugerido')
        ->where('vista.motivo', null));

    confirmar($importacion)->assertRedirect(route('admin.preciarios'))->assertSessionHas('exito');

    $version = PreciarioVersion::where('estado', EstadoVersion::Vigente)->sole();
    $precios = $version->precios()->with('item')->get()->mapWithKeys(fn (ItemPrecio $p) => [$p->item->codigo => $p->precio_unitario]);

    expect($version->id)->not->toBe($primera->id)
        ->and($version->cargada_por)->toBe($this->admin->id)
        ->and($version->nombre_archivo)->toBe('obra.xlsx')
        ->and($precios->all())->toEqual(['12.3.53' => '0.0000', '12.3.54' => '25.0000'])
        ->and($primera->refresh()->estado)->toBe(EstadoVersion::Archivada)
        ->and($importacion->refresh()->estado)->toBe(EstadoImportacion::Aplicada)
        ->and($importacion->preciario_version_id)->toBe($version->id);

    // Una segunda confirmación no carga otra versión.
    confirmar($importacion)->assertSessionHas('error');
    expect(PreciarioVersion::count())->toBe(2);
});

test('no se puede confirmar con conflictos sin decidir', function () {
    confirmar(cargar($this->obra, CATALOGO_INICIAL));
    $importacion = cargar($this->obra, CATALOGO_CORRIDO);

    confirmar($importacion)
        ->assertRedirect(route('admin.importaciones.show', $importacion))
        ->assertSessionHas('error');

    expect(PreciarioVersion::count())->toBe(1)
        ->and($importacion->refresh()->estado)->toBe(EstadoImportacion::Pendiente);
});

test('un segundo preciario no modifica el texto del catálogo sin marcarlo', function () {
    confirmar(cargar($this->obra, CATALOGO_INICIAL));

    $datos = CATALOGO_INICIAL;
    $datos[2] = [null, '53', 'Lavatorio.', 'u', 11]; // Cambio de texto que no es conflicto.
    $importacion = cargar($this->fondo, $datos, 'PRESUPUESTO FDO COMP.');

    $this->get(route('admin.importaciones.show', $importacion))->assertInertia(fn (Pagina $pagina) => $pagina
        ->has('vista.cambios', 1)
        ->where('vista.confirmacion.textos', 0));

    confirmar($importacion);
    $item = Item::where('codigo', '12.3.53')->sole();

    expect($item->designacion)->toBe('Lavatorio')
        ->and(PreciarioVersion::where('preciario_id', $this->fondo->id)->count())->toBe(1);

    $otra = cargar($this->fondo, $datos, 'PRESUPUESTO FDO COMP.');
    decidir($otra, ['cambios' => [8 => true]]);
    confirmar($otra);

    expect($item->refresh()->designacion)->toBe('Lavatorio.');
});

test('rechaza decisiones que no existen', function () {
    $importacion = cargar($this->obra, CATALOGO_INICIAL);

    $this->patch(route('admin.importaciones.decisiones', $importacion), [
        'conflictos' => [8 => 'borrar'], 'cambios' => [], 'rubros' => [], 'repetidos' => [],
    ])->assertSessionHasErrors('conflictos.8');
});

test('marca vigente y elimina borradores, pero no la vigente', function () {
    confirmar(cargar($this->obra, CATALOGO_INICIAL), false);
    confirmar(cargar($this->obra, CATALOGO_INICIAL), false);
    [$primera, $segunda] = PreciarioVersion::orderBy('id')->get();

    $this->post(route('admin.versiones.vigente', $primera))->assertSessionHas('exito');
    expect($primera->refresh()->estado)->toBe(EstadoVersion::Vigente);

    $this->delete(route('admin.versiones.eliminar', $primera))->assertSessionHas('error');
    $this->delete(route('admin.versiones.eliminar', $segunda))->assertSessionHas('exito');

    expect(PreciarioVersion::pluck('id')->all())->toBe([$primera->id])
        ->and(ItemPrecio::where('preciario_version_id', $segunda->id)->count())->toBe(0);

    $this->get(route('admin.preciarios'))->assertInertia(fn (Pagina $pagina) => $pagina
        ->component('Admin/Preciarios/Index')
        ->has('preciarios', 2)
        ->has('preciarios.0.versiones', 1)
        ->where('preciarios.0.versiones.0.estado', 'vigente')
        ->where('preciarios.0.versiones.0.precios', 3)
        ->has('pendientes', 0));

    $this->get(route('dashboard'))->assertInertia(fn (Pagina $pagina) => $pagina
        ->where('preciarios.0.mesBase', '2026-09-01')
        ->where('preciarios.1.mesBase', null));
});

test('descartar borra el archivo', function () {
    $importacion = cargar($this->obra, CATALOGO_INICIAL);

    $this->delete(route('admin.importaciones.descartar', $importacion))->assertRedirect(route('admin.preciarios'));

    Storage::disk('local')->assertMissing($importacion->archivo);
    expect($importacion->refresh()->estado)->toBe(EstadoImportacion::Descartada);
    $this->get(route('admin.importaciones.show', $importacion))->assertRedirect(route('admin.preciarios'));
});

test('la limpieza borra solo las pendientes y descartadas viejas', function () {
    $aplicada = cargar($this->obra, CATALOGO_INICIAL);
    confirmar($aplicada);
    $descartada = cargar($this->obra, CATALOGO_INICIAL);
    $this->delete(route('admin.importaciones.descartar', $descartada));
    $vieja = cargar($this->obra, CATALOGO_INICIAL);

    $this->travel(8)->days();
    $nueva = cargar($this->obra, CATALOGO_INICIAL);

    $this->artisan('cotiza:limpiar-importaciones')->assertSuccessful();

    expect(Importacion::orderBy('id')->pluck('id')->all())->toBe([$aplicada->id, $nueva->id]);
    Storage::disk('local')->assertMissing($vieja->archivo);
    Storage::disk('local')->assertExists([$aplicada->archivo, $nueva->archivo]);
});
