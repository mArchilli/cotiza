{{-- Una fila de la tabla del PDF: título de rubro, ítem o subtotal. Los anchos van en cada celda porque hay tablas anidadas. --}}
@php
    use App\Support\Formato;

    [$tipo, $dato] = $fila;
@endphp
@if ($tipo === 'rubro')
    <tr class="rubro">
        <td colspan="6">{{ $dato['numero'] === null ? '' : $dato['numero'].' · ' }}{{ $dato['nombre'] }}</td>
    </tr>
@elseif ($tipo === 'item')
    <tr class="item">
        <td style="width: {{ $anchos[0] }}%">{{ $dato['codigo'] ?: '—' }}</td>
        <td style="width: {{ $anchos[1] }}%">{{ $dato['designacion'] }}</td>
        <td style="width: {{ $anchos[2] }}%">{{ $dato['unidad'] }}</td>
        <td class="derecha" style="width: {{ $anchos[3] }}%">{{ $dato['cantidad'] === null ? '—' : Formato::cantidad($dato['cantidad']) }}</td>
        <td class="derecha" style="width: {{ $anchos[4] }}%">{{ $dato['precioUnitario'] === null ? '—' : Formato::pesos($dato['precioUnitario']) }}</td>
        <td class="derecha" style="width: {{ $anchos[5] }}%">{{ Formato::pesos($dato['importe']) }}</td>
    </tr>
@else
    <tr class="subtotal">
        <td colspan="5" class="derecha">Subtotal del rubro · {{ Formato::numero($dato['incidencia']) }} % del total{{ $conHonorarios ? ' de obra' : '' }}</td>
        <td class="derecha" style="width: {{ $anchos[5] }}%">{{ Formato::pesos($dato['subtotal']) }}</td>
    </tr>
@endif
