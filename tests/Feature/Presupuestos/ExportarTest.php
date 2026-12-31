<?php

use App\Enums\EstadoPresupuesto;
use App\Exportacion\NombreArchivo;
use App\Exportacion\Paleta;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use App\Models\Rubro;
use App\Models\User;
use App\Presupuestos\CalculadoraPresupuesto;
use App\Presupuestos\DocumentoPresupuesto;
use App\Support\Formato;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->withoutVite();
    $this->usuario = User::factory()->create(['name' => 'Ana Pérez', 'empresa' => 'Obras Sur']);
    $this->presupuesto = Presupuesto::factory()->create([
        'user_id' => $this->usuario->id,
        'escuela' => 'EP N° 5 "Ñandú"',
        'ajuste_tipo' => 'porcentaje',
        'ajuste_valor' => '7',
    ]);
    $rubro = Rubro::factory()->create(['nombre' => 'ALBAÑILERÍA']);

    // Cantidades y precios que con el ajuste dejan unitarios redondeados.
    foreach ([['3', '33.33'], ['7.5', '1234.5678'], ['1', '0.01']] as $i => [$cantidad, $precio]) {
        PresupuestoItem::factory()->create([
            'presupuesto_id' => $this->presupuesto->id,
            'rubro_id' => $rubro->id,
            'designacion' => $i === 0 ? '=2+2 no es una fórmula' : "Trabajo {$i}",
            'cantidad' => $cantidad,
            'precio_unitario_preciario' => $precio,
            'orden' => $i,
        ]);
    }
    app(CalculadoraPresupuesto::class)->recalcular($this->presupuesto);
    $this->presupuesto->forceFill(['estado' => EstadoPresupuesto::Aprobado, 'aprobado_at' => '2026-10-20 10:00:00'])->save();
    $this->documento = app(DocumentoPresupuesto::class)->armar($this->presupuesto);
    $this->actingAs($this->usuario);
});

test('el dueño baja o ve el PDF de un aprobado', function (array $parametros, string $disposicion) {
    $respuesta = $this->get(route('presupuestos.pdf', [$this->presupuesto, ...$parametros]))->assertOk();

    expect($respuesta->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($respuesta->getContent())->toStartWith('%PDF')
        ->and($respuesta->headers->get('Content-Disposition'))->toStartWith($disposicion)
        ->toContain("filename*=utf-8''".rawurlencode("Presupuesto {$this->presupuesto->etiqueta()} - EP N° 5 Ñandú.pdf"));
})->with([
    'ver' => [[], 'inline'],
    'descargar' => [['descargar' => 1], 'attachment'],
]);

test('PDF y Excel: ni en borrador ni para otra persona', function (string $ruta) {
    $url = route($ruta, $this->presupuesto);

    $this->actingAs(User::factory()->superadmin()->create())->get($url)->assertForbidden();

    $this->actingAs($this->usuario);
    $this->presupuesto->forceFill(['estado' => EstadoPresupuesto::Borrador, 'aprobado_at' => null])->save();

    $this->get($url)->assertStatus(409)->assertSee('Aprobalo para poder descargarlo');

    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));
})->with(['presupuestos.pdf', 'presupuestos.excel']);

test('la plantilla del PDF muestra lo mismo que el documento', function () {
    $html = view('pdf.presupuesto', ['documento' => $this->documento, 'colores' => Paleta::colores()])->render();

    expect($html)->toContain('EP N° 5 &quot;Ñandú&quot;', 'ALBAÑILERÍA', 'Obras Sur', '100,00 % del total')
        ->toContain(e($this->documento['totalEnLetras']), Formato::pesos($this->documento['total']));

    foreach ($this->documento['rubros'][0]['items'] as $item) {
        expect($html)->toContain(e($item['designacion']), Formato::pesos($item['importe']), Formato::pesos($item['precioUnitario']));
    }
});

test('el Excel tiene los mismos importes, como valores', function () {
    $respuesta = $this->get(route('presupuestos.excel', $this->presupuesto))->assertOk();

    expect($respuesta->headers->get('Content-Disposition'))->toStartWith('attachment')->toContain('.xlsx');

    $archivo = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($archivo, $respuesta->getContent());
    $hoja = IOFactory::load($archivo)->getSheetByName('Presupuesto');
    unlink($archivo);

    // Columna A => fila, para ubicar el encabezado y los ítems.
    $filas = collect(range(1, $hoja->getHighestRow()));
    $columna = fn (string $letra) => $filas->map(fn (int $f) => (string) $hoja->getCell($letra.$f)->getValue());
    $textos = $columna('A')->merge($columna('B'));

    expect($textos)->toContain(
        'Presupuesto '.$this->documento['etiqueta'],
        'Obras Sur',
        'EP N° 5 "Ñandú"',
        $this->documento['localidad'],
        $this->documento['preciario'],
        '01/10/2026',
        $this->documento['totalEnLetras'],
        'Importes según presupuesto aprobado el 20/10/2026',
    );

    $dinero = function (string $celda) use ($hoja) {
        expect($hoja->getCell($celda)->getDataType())->toBe(DataType::TYPE_NUMERIC);

        return number_format($hoja->getCell($celda)->getValue(), 2, '.', '');
    };
    $titulos = $columna('A')->search('Código') + 1;
    $suma = '0.00';

    foreach ($this->documento['rubros'][0]['items'] as $i => $item) {
        $fila = $titulos + 2 + $i; // títulos, rubro y después los ítems
        expect($hoja->getCell("B{$fila}")->getValue())->toBe($item['designacion'])
            ->and($hoja->getCell("B{$fila}")->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($dinero("E{$fila}"))->toBe(number_format((float) $item['precioUnitario'], 2, '.', ''))
            ->and($dinero("F{$fila}"))->toBe($item['importe']);
        $suma = bcadd($suma, $dinero("F{$fila}"), 2);
    }

    $total = $columna('A')->search('Total') + 1;

    expect($suma)->toBe($this->documento['total'])
        ->and($dinero("F{$total}"))->toBe($this->documento['total'])
        ->and($dinero('F'.($titulos + 5)))->toBe($this->documento['rubros'][0]['subtotal'])
        ->and(collect($hoja->getCellCollection()->getCoordinates())->filter(fn ($c) => $hoja->getCell($c)->getDataType() === DataType::TYPE_FORMULA))->toBeEmpty()
        ->and($hoja->getFreezePane())->toBe('A'.($titulos + 1))
        ->and($hoja->getPageSetup()->getRowsToRepeatAtTop())->toBe([$titulos, $titulos]);
});

test('el nombre del archivo no tiene caracteres que lo rompan', function (string $escuela, string $nombre) {
    expect(NombreArchivo::de('P-0001', $escuela, 'pdf'))->toBe($nombre);
})->with([
    ['Escuela 1/2: "La Ñata" <nueva>?*|\\', 'Presupuesto P-0001 - Escuela 1 2 La Ñata nueva.pdf'],
    ["EP\n\t 5 100%...", 'Presupuesto P-0001 - EP 5 100.pdf'],
    ['///', 'Presupuesto P-0001.pdf'],
    [str_repeat('á', 150), 'Presupuesto P-0001 - '.str_repeat('á', 100).'.pdf'],
]);

test('un nombre raro no rompe la descarga', function () {
    $this->presupuesto->forceFill(['escuela' => "A/B\\C%D\r\n\"E\" 🏫"])->save();

    $this->get(route('presupuestos.pdf', $this->presupuesto))->assertOk();
});

test('el script de la paleta genera los colores que usan el PDF y el Excel', function () {
    $destino = tempnam(sys_get_temp_dir(), 'paleta');
    Process::path(base_path())->run(['node', 'scripts/paleta-pdf.js', $destino])->throw();
    $generada = json_decode(file_get_contents($destino), true);
    unlink($destino);

    // La commiteada está al día con tailwind.config.js.
    expect($generada)->toBe(File::json(resource_path('pdf/paleta.json')));
    $generada = Paleta::colores();

    preg_match_all('/\$colores\[\'(\w+)\'\]/', file_get_contents(resource_path('views/pdf/presupuesto.blade.php')), $usados);
    expect(array_diff(array_unique($usados[1]), array_keys($generada)))->toBeEmpty()
        ->and($generada)->each->toMatch('/^#[0-9A-Fa-f]{6}$/');
});
