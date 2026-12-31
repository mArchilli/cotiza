@php
    use App\Support\Formato;

    // Mismo contenido y orden que Components/DocumentoPresupuesto.jsx.
    // DomPDF: nada de flexbox ni variables de CSS; tablas y CSS simple.
    // Los opcionales, solo si están cargados.
    $datos = array_filter([
        'Escuela' => $documento['escuela'],
        'Dirección' => $documento['direccion'],
        'Localidad' => $documento['localidad'],
        'Fecha' => Formato::dia($documento['fecha']),
        'Plazo de obra' => $documento['plazoObra'],
        'Precios' => $documento['manual'] ? null : $documento['preciario'].', mes base '.Formato::mes($documento['mesBase']),
    ]);

    // Con honorarios, la incidencia es sobre el total de obra, no sobre el general.
    $conHonorarios = $documento['honorarios'] !== null;

    // El color de quien emite el presupuesto.
    $propio = $documento['colores'];

    // Anchos de columna, en %. Los usan la tabla y los bloques que no se cortan.
    $manual = $documento['manual'];
    $anchos = $manual ? [7, 36, 9, 11, 18, 19] : [10, 33, 8, 10, 19, 20];
    $titulos = [$manual ? 'N°' : 'Código', $manual ? 'Descripción' : 'Designación', 'Unidad', 'Cantidad', 'Precio unitario', 'Importe'];

    // A mano no hay rubros: cada ítem es una fila, numerada donde va el código.
    $sueltos = array_map(fn (array $item) => [['item', ['codigo' => (string) $item['numero']] + $item]], $documento['items']);

    // El título del rubro viaja con su primer ítem y el subtotal con el último,
    // para que al cambiar de hoja ninguno quede solo.
    $bloques = $sueltos;
    foreach ($documento['rubros'] as $rubro) {
        $filas = array_map(fn (array $item) => [['item', $item]], $rubro['items']);
        array_unshift($filas[0], ['rubro', $rubro]);
        $filas[count($filas) - 1][] = ['subtotal', $rubro];
        array_push($bloques, ...$filas);
    }
@endphp
<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="utf-8">
    <title>Presupuesto {{ $documento['etiqueta'] }} - {{ $documento['escuela'] }}</title>
    <style>
        @page { margin: 15mm 14mm 18mm 14mm; }
        body { font-family: 'DejaVu Sans'; font-size: 9.5pt; line-height: 1.25; color: {{ $colores['texto'] }}; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; padding: 0; }
        .secundario { color: {{ $colores['secundario'] }}; }
        .banda { table-layout: fixed; background-color: {{ $propio['principal'] }}; color: {{ $propio['letra'] }}; margin-bottom: 8px; }
        .banda td { padding: 9px 10px; vertical-align: middle; overflow-wrap: break-word; word-wrap: break-word; }
        .banda .emisor { width: 64%; font-size: 17pt; font-weight: bold; }
        .banda .persona { font-size: 10pt; font-weight: normal; }
        .banda .numero { width: 36%; font-size: 12pt; text-align: right; }
        .encabezado { border-bottom: 2px solid {{ $propio['principal'] }}; margin-bottom: 8px; }
        .encabezado td { padding-bottom: 3px; }
        .items { table-layout: fixed; }
        .items thead { display: table-header-group; }
        .items tr { page-break-inside: avoid; }
        .items .bloque > td { padding: 0; }
        .items th, .items td { padding: 4px 3px; overflow-wrap: break-word; word-wrap: break-word; }
        .items th { font-size: 8.5pt; background-color: {{ $propio['principal'] }}; color: {{ $propio['letra'] }}; vertical-align: bottom; }
        .items .item td { border-bottom: 1px solid {{ $colores['bordeSuave'] }}; }
        .items .rubro td { background-color: {{ $propio['suave'] }}; font-weight: bold; border-bottom: 1px solid {{ $propio['principal'] }}; }
        .items .subtotal td { font-weight: bold; border-bottom: 2px solid {{ $propio['principal'] }}; }
        .items .derecha { text-align: right; }
        .total { margin-top: 12px; page-break-inside: avoid; }
        .total td { padding: 7px 10px; font-size: 15pt; font-weight: bold; background-color: {{ $propio['principal'] }}; color: {{ $propio['letra'] }}; }
        .total .parcial td { padding: 5px 10px; font-size: 11pt; background-color: transparent; color: {{ $colores['texto'] }}; border-bottom: 1px solid {{ $colores['bordeSuave'] }}; }
        .total .letras { padding: 6px 0 0; font-size: 10pt; font-weight: normal; background-color: transparent; color: {{ $colores['texto'] }}; }
    </style>
</head>
<body>
    <table class="banda">
        <tr>
            <td class="emisor">{{ $documento['emisor'] }}@if ($documento['emisorPersona'])<div class="persona">{{ $documento['emisorPersona'] }}</div>@endif</td>
            <td class="numero">Presupuesto {{ $documento['etiqueta'] }}</td>
        </tr>
    </table>

    <table class="encabezado">
        @foreach ($datos as $nombre => $valor)
            <tr>
                <td>
                    <span class="secundario">{{ $nombre }}:</span> <strong>{{ $valor }}</strong>
                </td>
            </tr>
        @endforeach
    </table>

    <table class="items">
        <thead>
            <tr>
                @foreach ($titulos as $i => $titulo)
                    <th class="{{ $i > 2 ? 'derecha' : '' }}" style="width: {{ $anchos[$i] }}%">{{ $titulo }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($bloques as $filas)
                @if (count($filas) === 1)
                    @include('pdf.fila', ['fila' => $filas[0]])
                @else
                    <tr class="bloque">
                        <td colspan="6">
                            <table class="items">
                                {{-- Fila sin alto: DomPDF toma los anchos de la primera. --}}
                                <tr>
                                    @foreach ($anchos as $ancho)
                                        <td style="width: {{ $ancho }}%; height: 0; padding-top: 0; padding-bottom: 0; line-height: 0; font-size: 0"></td>
                                    @endforeach
                                </tr>
                                @foreach ($filas as $fila)
                                    @include('pdf.fila', ['fila' => $fila])
                                @endforeach
                            </table>
                        </td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <table class="total">
        @if ($documento['honorarios'])
            <tr class="parcial">
                <td>Total de obra</td>
                <td style="text-align: right">{{ Formato::pesos($documento['totalObra']) }}</td>
            </tr>
            <tr class="parcial">
                <td>Honorarios del representante técnico{{ $documento['honorarios']['porcentaje'] === null ? '' : ' ('.Formato::cantidad($documento['honorarios']['porcentaje']).' %)' }}</td>
                <td style="text-align: right">{{ Formato::pesos($documento['honorarios']['importe']) }}</td>
            </tr>
        @endif
        <tr>
            <td>{{ $documento['honorarios'] ? 'Total general' : 'Total' }}</td>
            <td style="text-align: right">{{ Formato::pesos($documento['total']) }}</td>
        </tr>
        <tr>
            <td colspan="2" class="letras">{{ $documento['totalEnLetras'] }}</td>
        </tr>
    </table>
</body>
</html>
