<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 22mm 14mm 18mm 14mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #222; line-height: 1.45; }
    .cab { border-bottom: 2px solid #BE0814; padding-bottom: 6px; margin-bottom: 10px; }
    .cab h1 { font-size: 18px; margin: 0; color: #BE0814; }
    .cab .sub { color: #666; font-size: 9px; margin-top: 2px; }
    .meta { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .meta td { border: 1px solid #ddd; padding: 3px 6px; font-size: 9px; }
    .meta td.k { background: #f6f1e0; width: 18%; font-weight: bold; }
    h2 { font-size: 13px; margin: 16px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #ccc; color: #333; }
    h3 { font-size: 11px; margin: 10px 0 4px; }
    table.t, .cuerpo table { width: 100%; border-collapse: collapse; margin: 6px 0; page-break-inside: auto; }
    .cuerpo th, .cuerpo td { border: 1px solid #ccc; padding: 3px 5px; font-size: 9px; vertical-align: top; }
    .cuerpo th { background: #f6f1e0; text-align: left; }
    .cuerpo tr { page-break-inside: avoid; }
    .cuerpo ul { margin: 4px 0 4px 16px; padding: 0; }
    .pie { position: fixed; bottom: -10mm; left: 0; right: 0; text-align: center; font-size: 8px; color: #888; }
</style>
</head>
<body>
<div class="pie">Caprixo · Análisis de ventas #{{ $analisis->id }} · Generado con {{ $analisis->modelo ?: 'Claude' }} el {{ $analisis->updated_at->format('d-m-Y H:i') }} · Revisar antes de tomar decisiones</div>

<div class="cab">
    <h1>Análisis de ventas</h1>
    <div class="sub">{{ $analisis->titulo }}</div>
</div>

<table class="meta">
    @foreach($filtros as $k => $v)
        <tr><td class="k">{{ ucfirst($k) }}</td><td>{{ is_array($v) ? implode(', ', $v) : $v }}</td></tr>
    @endforeach
    @if($totales)
        <tr><td class="k">Totales</td><td>{{ number_format($totales['pedidos'], 0, ',', '.') }} pedidos · {{ number_format($totales['unidades'], 0, ',', '.') }} unidades · ${{ number_format($totales['ingresos'], 0, ',', '.') }} · {{ $totales['productos_distintos'] }} productos distintos</td></tr>
    @endif
</table>

<div class="cuerpo">{!! $cuerpo !!}</div>
</body>
</html>
