<?php

use App\Enums\EstadoPresupuesto;
use App\Exportacion\ColorDocumento;
use App\Exportacion\ExcelPresupuesto;
use App\Exportacion\Paleta;
use App\Models\PreciarioVersion;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use App\Models\User;
use App\Presupuestos\DocumentoPresupuesto;
use Inertia\Testing\AssertableInertia as Pagina;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->withoutVite();
    $this->usuario = User::factory()->create(['name' => 'Ana Pérez', 'empresa' => 'Obras Sur']);
    $this->presupuesto = Presupuesto::factory()->create(['user_id' => $this->usuario->id]);
    PresupuestoItem::factory()->create(['presupuesto_id' => $this->presupuesto->id]);
    $this->actingAs($this->usuario);
});

function documentoDe(Presupuesto $presupuesto): array
{
    return app(DocumentoPresupuesto::class)->armar($presupuesto->fresh());
}

function htmlDelPdf(Presupuesto $presupuesto): string
{
    return view('pdf.presupuesto', ['documento' => documentoDe($presupuesto), 'colores' => Paleta::colores()])->render();
}

function hojaDe(Presupuesto $presupuesto)
{
    $archivo = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($archivo, app(ExcelPresupuesto::class)->generar(documentoDe($presupuesto), '2026-10-20'));
    $hoja = IOFactory::load($archivo)->getActiveSheet();
    unlink($archivo);

    return $hoja;
}

/** Todo lo escrito en la hoja. */
function textosDe($hoja): array
{
    return array_values(array_filter(array_merge(...$hoja->toArray(null, false, false))));
}

const OPCIONALES = ['direccion_establecimiento' => 'Calle 12 N° 345', 'plazo_obra' => '120 días corridos'];

function datosDeAlta(array $extra = []): array
{
    $version = PreciarioVersion::factory()->create();
    $version->marcarVigente();

    return [
        'escuela' => 'EP 1',
        'localidad' => 'La Plata',
        'fecha' => '2026-12-31',
        'preciario_id' => $version->preciario_id,
        ...$extra,
    ];
}

test('se puede crear con y sin dirección y plazo de obra', function (array $extra, ?string $direccion, ?string $plazo) {
    $this->post(route('presupuestos.store'), datosDeAlta($extra))->assertSessionHasNoErrors();

    expect(Presupuesto::latest('id')->first())
        ->direccion_establecimiento->toBe($direccion)
        ->plazo_obra->toBe($plazo);
})->with([
    'con' => [OPCIONALES, 'Calle 12 N° 345', '120 días corridos'],
    'vacíos' => [['direccion_establecimiento' => '', 'plazo_obra' => ''], null, null],
    'sin mandarlos' => [[], null, null],
]);

test('se editan, se borran y tienen un largo máximo', function () {
    $base = ['escuela' => 'EP 1', 'localidad' => 'La Plata', 'fecha' => '2026-12-31'];
    $url = route('presupuestos.update', $this->presupuesto);

    $this->put($url, [...$base, ...OPCIONALES])->assertSessionHasNoErrors();
    expect($this->presupuesto->fresh()->plazo_obra)->toBe('120 días corridos');

    $this->put($url, [...$base, 'direccion_establecimiento' => '', 'plazo_obra' => ''])->assertSessionHasNoErrors();
    expect($this->presupuesto->fresh()->plazo_obra)->toBeNull();

    $this->put($url, [...$base, 'direccion_establecimiento' => str_repeat('a', 256), 'plazo_obra' => str_repeat('a', 101)])
        ->assertSessionHasErrors(['direccion_establecimiento', 'plazo_obra']);
});

test('documento, PDF y Excel los muestran solo si están cargados', function () {
    expect(documentoDe($this->presupuesto))->direccion->toBeNull()->plazoObra->toBeNull()
        ->and(htmlDelPdf($this->presupuesto))->not->toContain('Dirección:')->not->toContain('Plazo de obra:')
        ->and(textosDe(hojaDe($this->presupuesto)))->not->toContain('Dirección')->not->toContain('Plazo de obra');

    $this->presupuesto->update(OPCIONALES);

    expect(documentoDe($this->presupuesto))->direccion->toBe('Calle 12 N° 345')->plazoObra->toBe('120 días corridos')
        ->and(htmlDelPdf($this->presupuesto))->toContain('Dirección:', 'Calle 12 N° 345', 'Plazo de obra:', '120 días corridos')
        ->and(textosDe(hojaDe($this->presupuesto)))->toContain('Dirección', 'Calle 12 N° 345', 'Plazo de obra', '120 días corridos');
});

test('duplicar los copia', function () {
    $this->presupuesto->update(OPCIONALES);
    $this->post(route('presupuestos.duplicar', $this->presupuesto))->assertRedirect();

    expect(Presupuesto::latest('id')->first())
        ->id->not->toBe($this->presupuesto->id)
        ->direccion_establecimiento->toBe('Calle 12 N° 345')
        ->plazo_obra->toBe('120 días corridos');
});

test('un aprobado no los deja editar', function () {
    $this->presupuesto->forceFill(['estado' => EstadoPresupuesto::Aprobado, 'aprobado_at' => now()])->save();

    $this->putJson(route('presupuestos.update', $this->presupuesto), [
        'escuela' => 'EP 1', 'localidad' => 'La Plata', 'fecha' => '2026-12-31', ...OPCIONALES,
    ])->assertStatus(423);

    expect($this->presupuesto->fresh()->plazo_obra)->toBeNull();
});

test('el encabezado muestra la empresa con el nombre debajo o, si no tiene, el nombre solo', function (?string $empresa, string $emisor, ?string $persona) {
    $this->usuario->update(['empresa' => $empresa]);

    expect(documentoDe($this->presupuesto)['emisor'])->toBe($emisor)
        ->and(documentoDe($this->presupuesto)['emisorPersona'])->toBe($persona)
        ->and(htmlDelPdf($this->presupuesto))->toContain('<td class="emisor">'.$emisor.($persona ? '<div class="persona">'.$persona.'</div>' : '').'</td>')
        ->and(hojaDe($this->presupuesto)->getCell('A1')->getValue())->toBe($emisor)
        ->and(hojaDe($this->presupuesto)->getCell('A2')->getValue())->toBe($persona ?? 'Presupuesto '.$this->presupuesto->etiqueta());
})->with([['Obras Sur', 'Obras Sur', 'Ana Pérez'], [null, 'Ana Pérez', null]]);

test('un contratista no cambia su empresa ni su color desde el perfil', function () {
    $this->patch(route('profile.update'), [
        'name' => 'Ana', 'email' => $this->usuario->email, 'empresa' => 'Otra', 'color_pdf' => '#000000',
    ])->assertSessionHasNoErrors();

    expect($this->usuario->fresh())->name->toBe('Ana')->empresa->toBe('Obras Sur')->color_pdf->toBeNull();

    $this->get(route('profile.edit'))->assertInertia(fn (Pagina $p) => $p
        ->where('emisor.empresa', 'Obras Sur')
        ->where('coloresPdf', null));
});

test('el superadmin carga su empresa y su color desde el perfil', function () {
    $admin = User::factory()->superadmin()->create();
    $this->actingAs($admin)->patch(route('profile.update'), [
        'name' => 'Dueño', 'email' => $admin->email, 'empresa' => 'Estudio Uno', 'color_pdf' => '#8f3d28',
    ])->assertSessionHasNoErrors();

    expect($admin->fresh())->empresa->toBe('Estudio Uno')->color_pdf->toBe('#8F3D28');
});

test('el superadmin carga la empresa y el color de un contratista', function () {
    $admin = User::factory()->superadmin()->create();
    $datos = ['name' => 'Ana', 'email' => $this->usuario->email, 'empresa' => 'Nueva SA', 'color_pdf' => '#32572B'];

    $this->put(route('admin.contratistas.update', $this->usuario), $datos)->assertForbidden();
    expect($this->usuario->fresh()->color_pdf)->toBeNull();

    $this->actingAs($admin)->put(route('admin.contratistas.update', $this->usuario), $datos)->assertSessionHasNoErrors();
    expect($this->usuario->fresh())->empresa->toBe('Nueva SA')->color_pdf->toBe('#32572B');
});

test('se rechaza un color mal escrito o que no se puede leer', function (string $color, string $mensaje) {
    $this->actingAs(User::factory()->superadmin()->create())
        ->put(route('admin.contratistas.update', $this->usuario), [
            'name' => 'Ana', 'email' => $this->usuario->email, 'color_pdf' => $color,
        ])->assertSessionHasErrors(['color_pdf' => $mensaje]);

    expect($this->usuario->fresh()->color_pdf)->toBeNull();
})->with([
    ['rojo', 'El color tiene que tener la forma #RRGGBB.'],
    ['#12345', 'El color tiene que tener la forma #RRGGBB.'],
    ['#777777', 'Con ese color el texto no se lee bien, ni en blanco ni en oscuro. Elegí uno más oscuro o más claro.'],
]);

test('la letra se elige según el color', function () {
    $colores = Paleta::colores();

    expect(ColorDocumento::letra('#000000'))->toBe($colores['blanco'])
        ->and(ColorDocumento::letra('#FFFF00'))->toBe($colores['texto'])
        ->and(ColorDocumento::letra('#777777'))->toBeNull();
});

test('todos los colores sugeridos se pueden elegir', function () {
    expect(Paleta::sugeridos())->toHaveCount(8);

    foreach (Paleta::sugeridos() as $sugerido) {
        expect(ColorDocumento::letra($sugerido['color']))->not->toBeNull($sugerido['nombre']);
    }
});

test('sin color propio se usa el de la paleta', function () {
    $colores = Paleta::colores();

    expect(documentoDe($this->presupuesto)['colores'])->toBe([
        'principal' => $colores['marca'],
        'letra' => $colores['blanco'],
        'suave' => $colores['fondoRubro'],
    ]);
});

test('el PDF y el Excel usan el color del dueño del presupuesto', function (string $color) {
    $this->usuario->forceFill(['color_pdf' => $color])->save();
    // Otro usuario con otro color no influye.
    User::factory()->create()->forceFill(['color_pdf' => '#000000'])->save();
    $colores = documentoDe($this->presupuesto)['colores'];
    $hoja = hojaDe($this->presupuesto);

    expect($colores['principal'])->toBe($color)
        ->and(htmlDelPdf($this->presupuesto))->toContain("background-color: {$color}; color: {$colores['letra']}")
        ->and($hoja->getStyle('A1')->getFill()->getStartColor()->getARGB())->toBe('FF'.ltrim($color, '#'))
        ->and($hoja->getStyle('A1')->getFont()->getColor()->getARGB())->toBe('FF'.ltrim($colores['letra'], '#'));
})->with(['#8F3D28', '#EDC24C']);
