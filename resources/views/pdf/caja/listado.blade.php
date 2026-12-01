@php
    $clp = fn ($n) => '$' . number_format((int) $n, 0, ',', '.');
    $dif = fn ($n) => ($n > 0 ? '+' : ($n < 0 ? '−' : '')) . '$' . number_format(abs((int) $n), 0, ',', '.');
@endphp
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Listado de cajas</title>@include('pdf.caja._estilos')</head>
<body>
    <div class="cab">
        <h1>{{ config('caja.negocio') }} · Listado de cajas</h1>
        <div class="muted">
            Periodo {{ $filtros['desde'] ? \Carbon\Carbon::parse($filtros['desde'])->format('d-m-Y') : 'inicio' }} a {{ $filtros['hasta'] ? \Carbon\Carbon::parse($filtros['hasta'])->format('d-m-Y') : 'hoy' }}
            @if (!empty($filtros['estado'])) · {{ $filtros['estado'] === 'abierta' ? 'Solo abiertas' : 'Solo cerradas' }}@endif
            @if ($responsable) · Responsable: {{ $responsable }}@endif
            · {{ count($filas) }} cajas · Emitido {{ now()->format('d-m-Y H:i') }}
        </div>
    </div>

    <table>
        <thead>
            <tr><th>Caja</th><th>Responsable</th><th>Apertura</th><th>Cierre</th><th>Estado</th><th class="right">Inicial</th><th class="right">N° ventas</th><th class="right">Ventas</th>
                @foreach ($medios as $m)<th class="right">{{ $m }}</th>@endforeach
                <th class="right">Retiros</th><th class="right">Gastos</th><th class="right">Faltante</th><th class="right">Sobrante</th></tr>
        </thead>
        <tbody>
        @foreach ($filas as $f)
            <tr>
                <td>{{ $f['folio'] }}</td><td>{{ $f['responsable'] }}</td>
                <td>{{ $f['abierta_at']?->format('d-m-y H:i') }}</td><td>{{ $f['cerrada_at']?->format('d-m-y H:i') ?? '—' }}</td>
                <td>{{ $f['estado'] === 'abierta' ? 'Abierta' : 'Cerrada' }}{{ $f['aprobada'] ? ' ✓' : '' }}</td>
                <td class="right">{{ $clp($f['inicial']) }}</td><td class="right">{{ $f['n_ventas'] }}</td><td class="right">{{ $clp($f['ventas']) }}</td>
                @foreach ($medios as $k => $_)<td class="right">{{ $clp($f['medios'][$k]['ventas'] ?? 0) }}</td>@endforeach
                <td class="right">{{ $clp($f['retiros']) }}</td><td class="right">{{ $clp($f['gastos']) }}</td>
                <td class="right {{ ($f['faltante'] ?? 0) > 0 ? 'malo' : '' }}">{{ $f['faltante'] === null ? '—' : $clp($f['faltante']) }}</td>
                <td class="right {{ ($f['sobrante'] ?? 0) > 0 ? 'medio' : '' }}">{{ $f['sobrante'] === null ? '—' : $clp($f['sobrante']) }}</td>
            </tr>
        @endforeach
        <tr class="tot">
            <td colspan="6">Totales</td><td class="right">{{ number_format($tot['n_ventas'], 0, ',', '.') }}</td><td class="right">{{ $clp($tot['ventas']) }}</td>
            @foreach ($medios as $k => $_)<td class="right">{{ $clp($tot['por_medio'][$k] ?? 0) }}</td>@endforeach
            <td class="right">{{ $clp($tot['retiros']) }}</td><td class="right">{{ $clp($tot['gastos']) }}</td><td class="right">{{ $clp($tot['faltante']) }}</td><td class="right">{{ $clp($tot['sobrante']) }}</td>
        </tr>
        </tbody>
    </table>
    <div class="pie">Faltante y sobrante corresponden a la cuadratura declarada al cerrar cada caja (— en cajas abiertas). Documento interno de control.</div>
</body></html>
