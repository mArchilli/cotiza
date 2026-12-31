@php
    use App\Support\Formato;

    // Mismo contenido y orden que Components/DocumentoPresupuesto.jsx.
    // DomPDF: nada de flexbox ni variables de CSS; tablas y CSS simple.
    $datos = [
        'Escuela' => $documento['escuela'],
        'Localidad' => $documento['localidad'],
        'Fecha' => Formato::dia($documento['fecha']),
        'Precios' => $documento['preciario'].', mes base '.Formato::mes($documento['mesBase']),
    ];

    // Anchos de columna, en %. Los usan la tabla y los bloques que no se cortan.
    $anchos = [10, 33, 8, 10, 19, 20];

    // El título del rubro viaja con su primer ítem y el subtotal con el último,
    // para que al cambiar de hoja ninguno quede solo.
    $bloques = [];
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
        .titulo { font-size: 17pt; font-weight: bold; color: {{ $colores['marca'] }}; }
        .encabezado { border-bottom: 2px solid {{ $colores['borde'] }}; margin-bottom: 8px; }
        .encabezado td { padding-bottom: 6px; }
        .items { table-layout: fixed; }
        .items thead { display: table-header-group; }
        .items tr { page-break-inside: avoid; }
        .items .bloque > td { padding: 0; }
        .items th, .items td { padding: 4px 3px; overflow-wrap: break-word; word-wrap: break-word; }
        .items th { font-size: 8.5pt; color: {{ $colores['secundario'] }}; border-bottom: 2px solid {{ $colores['borde'] }}; vertical-align: bottom; }
        .items .item td { border-bottom: 1px solid {{ $colores['bordeSuave'] }}; }
        .items .rubro td { background-color: {{ $colores['fondoRubro'] }}; font-weight: bold; border-bottom: 1px solid {{ $colores['borde'] }}; }
        .items .subtotal td { font-weight: bold; border-bottom: 2px solid {{ $colores['borde'] }}; }
        .items .derecha { text-align: right; }
        .total { margin-top: 12px; border-top: 3px solid {{ $colores['marca'] }}; page-break-inside: avoid; }
        .total td { padding-top: 6px; font-size: 15pt; font-weight: bold; }
        .total .letras { font-size: 10pt; font-weight: normal; }
    </style>
</head>
<body>
    <table class="encabezado">
        <tr>
            <td class="titulo">Presupuesto {{ $documento['etiqueta'] }}</td>
            <td style="text-align: right">
                <strong>{{ $documento['autor']['nombre'] }}</strong>
                @if ($documento['autor']['empresa'])
                    <br>{{ $documento['autor']['empresa'] }}
                @endif
            </td>
        </tr>
        @foreach ($datos as $nombre => $valor)
            <tr>
                <td colspan="2" style="padding-bottom: 3px">
                    <span class="secundario">{{ $nombre }}:</span> <strong>{{ $valor ?: '—' }}</strong>
                </td>
            </tr>
        @endforeach
    </table>

    <table class="items">
        <thead>
            <tr>
                @foreach (['Código', 'Designación', 'Unidad', 'Cantidad', 'Precio unitario', 'Importe'] as $i => $titulo)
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
        <tr>
            <td>Total</td>
            <td style="text-align: right">{{ Formato::pesos($documento['total']) }}</td>
        </tr>
        <tr>
            <td colspan="2" class="letras">{{ $documento['totalEnLetras'] }}</td>
        </tr>
    </table>
</body>
</html>
