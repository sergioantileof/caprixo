@php
    $clp = fn ($n) => '$' . number_format((int) $n, 0, ',', '.');
    $titulo = config('caja.movimientos')[$mov->tipo] ?? 'Movimiento de caja';
@endphp
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Comprobante N° {{ $mov->id }}</title>@include('pdf.caja._estilos')</head>
<body>
    <div class="cab">
        <h1>{{ config('caja.negocio') }}</h1>
        <div class="muted">Comprobante de {{ mb_strtolower($titulo) }}</div>
    </div>

    <table>
        <tr><td class="muted" style="width:32%;">Comprobante N°</td><td class="bold">{{ str_pad($mov->id, 6, '0', STR_PAD_LEFT) }}</td></tr>
        <tr><td class="muted">Fecha y hora</td><td>{{ $mov->created_at->format('d-m-Y H:i') }}</td></tr>
        <tr><td class="muted">Caja N°</td><td>{{ $caja->id }} (abierta el {{ $caja->abierta_at->format('d-m-Y H:i') }})</td></tr>
        <tr><td class="muted">Responsable de la caja</td><td>{{ trim(($caja->responsable->name ?? '') . ' ' . ($caja->responsable->lastname ?? '')) }}</td></tr>
        <tr><td class="muted">Registrado por</td><td>{{ trim(($mov->usuario->name ?? '') . ' ' . ($mov->usuario->lastname ?? '')) }}</td></tr>
        <tr><td class="muted">Tipo</td><td>{{ $titulo }}</td></tr>
        <tr><td class="muted">Motivo</td><td>{{ $mov->motivo }}</td></tr>
        @if ($mov->detalle)<tr><td class="muted">Detalle</td><td>{{ $mov->detalle }}</td></tr>@endif
    </table>

    <table style="margin-top:12px;">
        <tr class="tot"><td style="font-size:13px;">Monto {{ $mov->tipo === 'ingreso' ? 'ingresado' : 'retirado' }} (efectivo)</td><td class="right" style="font-size:16px;">{{ $clp($mov->monto) }}</td></tr>
    </table>

    <table class="firma">
        <tr>
            <td><div class="linea">Entrega (responsable de caja)</div></td>
            <td><div class="linea">Recibe (nombre, RUT y firma)</div></td>
        </tr>
    </table>
    <div class="pie">Documento interno de control de caja, sin valor tributario. Emitido el {{ now()->format('d-m-Y H:i') }}.</div>
</body></html>
