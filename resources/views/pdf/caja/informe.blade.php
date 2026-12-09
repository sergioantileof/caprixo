@php
    $clp = fn ($n) => '$' . number_format((int) $n, 0, ',', '.');
    $dif = fn ($n) => ($n > 0 ? '+' : ($n < 0 ? '−' : '')) . '$' . number_format(abs((int) $n), 0, ',', '.');
    $q = $resumen['cuadratura']; $t = $q['totales']; $abierta = $caja->estaAbierta();
    $nombre = fn ($u) => trim(($u->name ?? '') . ' ' . ($u->lastname ?? '')) ?: '—';
@endphp
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Caja N° {{ $caja->id }}</title>@include('pdf.caja._estilos')</head>
<body>
    <div class="cab">
        <h1>{{ config('caja.negocio') }} · Informe de caja N° {{ $caja->id }}</h1>
        <div class="muted">{{ $abierta ? 'CAJA AÚN ABIERTA: cifras al ' . now()->format('d-m-Y H:i') : 'Cuadratura de cierre' }}</div>
    </div>

    <table>
        <tr><td class="muted" style="width:20%;">Responsable</td><td style="width:30%;">{{ $nombre($caja->responsable) }}</td><td class="muted" style="width:20%;">Apertura</td><td>{{ $caja->abierta_at->format('d-m-Y H:i') }} · inicio {{ $clp($caja->monto_inicial) }}</td></tr>
        <tr><td class="muted">Estado</td><td>{{ $abierta ? 'Abierta' : 'Cerrada' }}{{ $caja->aprobada_at ? ' y aprobada' : '' }}</td><td class="muted">Cierre</td><td>{{ $caja->cerrada_at ? $caja->cerrada_at->format('d-m-Y H:i') . ' por ' . $nombre($caja->cerradaPor) : '—' }}</td></tr>
    </table>

    <h2>Resumen</h2>
    <table class="kpi"><tr>
        <td>Ventas<br><span class="v">{{ $clp($t['ventas']) }}</span><br><span class="muted">{{ $resumen['n_ventas'] }} ventas</span></td>
        <td>Descuentos<br><span class="v">{{ $clp($resumen['descuentos']) }}</span></td>
        <td>Retiros<br><span class="v">{{ $clp($t['retiros']) }}</span></td>
        <td>Gastos<br><span class="v">{{ $clp($t['gastos']) }}</span></td>
        <td>Ingresos<br><span class="v">{{ $clp($t['ingresos']) }}</span></td>
    </tr></table>

    <h2>Cuadratura por medio de pago</h2>
    <table>
        <thead><tr><th>Medio de pago</th><th class="right">Ventas</th><th class="right">Esperado</th><th class="right">Declarado</th><th class="right">Diferencia</th><th>Resultado</th></tr></thead>
        <tbody>
        @foreach ($q['medios'] as $m)
            <tr>
                <td>{{ $m['etiqueta'] }}</td><td class="right">{{ $clp($m['ventas']) }}</td><td class="right">{{ $clp($m['esperado']) }}</td>
                <td class="right">{{ $m['declarado'] === null ? '—' : $clp($m['declarado']) }}</td>
                <td class="right">{{ $m['diferencia'] === null ? '—' : $dif($m['diferencia']) }}</td>
                <td class="{{ $m['resultado'] === 'faltante' ? 'malo' : ($m['resultado'] === 'sobrante' ? 'medio' : 'ok') }}">{{ ['cuadra' => 'Cuadra', 'faltante' => 'Faltante', 'sobrante' => 'Sobrante'][$m['resultado']] ?? '—' }}</td>
            </tr>
        @endforeach
        <tr class="tot"><td>Total</td><td class="right">{{ $clp($t['ventas']) }}</td><td class="right">{{ $clp($t['esperado']) }}</td>
            <td class="right">{{ $abierta ? '—' : $clp($t['declarado']) }}</td><td class="right">{{ $abierta ? '—' : $dif($t['sobrante'] - $t['faltante']) }}</td>
            <td>{{ $abierta ? '' : 'Faltante ' . $clp($t['faltante']) . ' · Sobrante ' . $clp($t['sobrante']) }}</td></tr>
        </tbody>
    </table>
    <div class="muted" style="margin-top:4px;">Efectivo esperado = inicio {{ $clp($t['inicial']) }} + ventas en efectivo + ingresos {{ $clp($t['ingresos']) }} − retiros {{ $clp($t['retiros']) }} − gastos {{ $clp($t['gastos']) }}.</div>

    @if (!empty($resumen['arqueo']))
        <h2>Conteo de billetes y monedas</h2>
        <table>
            <thead><tr><th>Denominación</th><th style="text-align:right;">Cantidad</th><th style="text-align:right;">Subtotal</th></tr></thead>
            <tbody>
                @foreach ($resumen['arqueo']['detalle'] as $d)
                    @if ($d['cantidad'] > 0)
                        <tr><td>{{ $d['tipo'] }} ${{ number_format($d['valor'], 0, ',', '.') }}</td><td style="text-align:right;">{{ number_format($d['cantidad'], 0, ',', '.') }}</td><td style="text-align:right;">${{ number_format($d['subtotal'], 0, ',', '.') }}</td></tr>
                    @endif
                @endforeach
                <tr><td colspan="2"><strong>Total efectivo contado</strong></td><td style="text-align:right;"><strong>${{ number_format($resumen['arqueo']['total'], 0, ',', '.') }}</strong></td></tr>
            </tbody>
        </table>
    @endif

    @if ($caja->nota_apertura || $caja->nota_cierre)
        <h2>Observaciones</h2>
        @if ($caja->nota_apertura)<div>Apertura: {{ $caja->nota_apertura }}</div>@endif
        @if ($caja->nota_cierre)<div>Cierre: {{ $caja->nota_cierre }}</div>@endif
    @endif

    <h2>Movimientos de efectivo</h2>
    <table>
        <thead><tr><th>N°</th><th>Hora</th><th>Tipo</th><th>Motivo</th><th>Registró</th><th class="right">Monto</th></tr></thead>
        <tbody>
        @forelse ($caja->movimientos->sortBy('id') as $mv)
            <tr><td>{{ $mv->id }}</td><td>{{ $mv->created_at->format('d-m H:i') }}</td><td>{{ config('caja.movimientos')[$mv->tipo] ?? $mv->tipo }}</td>
                <td>{{ $mv->motivo }}{{ $mv->detalle ? ' · ' . $mv->detalle : '' }}</td><td>{{ $mv->usuario->name ?? '' }}</td>
                <td class="right">{{ $mv->tipo === 'ingreso' ? '+' : '−' }} {{ $clp($mv->monto) }}</td></tr>
        @empty
            <tr><td colspan="6" class="muted">Sin movimientos.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if ($anuladas->count())
        <h2>Ventas anuladas ({{ $anuladas->count() }})</h2>
        <table>
            <thead><tr><th>Venta</th><th>Hora</th><th>Medio</th><th class="right">Total</th><th>Motivo</th></tr></thead>
            <tbody>
            @foreach ($anuladas as $v)
                <tr><td>#{{ $v->id }}</td><td>{{ \Carbon\Carbon::parse($v->created_at)->format('d-m H:i') }}</td><td>{{ config('caja.medios')[$v->medio_pago] ?? ucfirst($v->medio_pago) }}</td><td class="right">{{ $clp($v->total) }}</td><td>{{ $v->anulado_motivo }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @if ($caja->aprobada_at)
        <div style="margin-top:10px;" class="ok">Cuadratura aprobada el {{ $caja->aprobada_at->format('d-m-Y H:i') }} por {{ $nombre($caja->aprobadaPor) }}{{ $caja->nota_aprobacion ? ': ' . $caja->nota_aprobacion : '' }}</div>
    @endif

    <table class="firma">
        <tr><td><div class="linea">Responsable de caja</div></td><td><div class="linea">Revisado por</div></td></tr>
    </table>
    <div class="pie">Informe interno de control de caja. Emitido el {{ now()->format('d-m-Y H:i') }}.</div>
</body></html>
