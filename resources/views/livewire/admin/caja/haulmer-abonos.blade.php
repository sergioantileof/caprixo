@php
    $r = $this->resumen;
    $clp = fn ($n) => '$' . number_format((float) $n, 0, ',', '.');
    $dias = $r['dias'];
    $maxNeto = max(1, (float) $dias->max('neto'));
    $diasSem = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];
    $medios = \App\Models\HaulmerTransaccion::MEDIOS;
    $kpis = [
        ['Ventas (bruto)', $clp($r['total']['bruto']), number_format($r['total']['n'], 0, ',', '.') . ' transacciones con abono en el período'],
        ['Comisiones', $clp($r['total']['comision']), $r['total']['bruto'] > 0 ? number_format($r['total']['comision'] / $r['total']['bruto'] * 100, 2, ',', '.') . '% de las ventas' : '—'],
        ['Total a recibir (neto)', $clp($r['total']['neto']), 'ventas menos comisiones'],
        ['Ya abonado', $clp($r['abonado']), 'fechas de abono hasta hoy'],
        ['Por abonar', $clp($r['por_abonar']), 'fechas de abono posteriores a hoy'],
    ];
@endphp
<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Ventas / <a href="{{ route('haulmer.ventas') }}">Ventas POS</a> / <span>Abonos</span></p>
            <h1>Abonos de las máquinas POS</h1>
            <p>Ventas con tarjeta, comisiones y monto depositado en la cuenta bancaria, agrupados por fecha de abono.</p>
        </div>
        <a class="btn-outline-verde px-3" style="text-decoration:none;" href="{{ route('haulmer.ventas') }}">← Volver a Ventas POS</a>
    </div>

    <div class="admin-panel mb-3">
        <div class="row g-2 p-3 align-items-end">
            <div class="col-6 col-md-2"><label class="form-label small mb-0">Abono desde</label><input type="date" class="form-control form-control-sm" wire:model.live="desde"></div>
            <div class="col-6 col-md-2"><label class="form-label small mb-0">Abono hasta</label><input type="date" class="form-control form-control-sm" wire:model.live="hasta"></div>
            <div class="col-12 col-md-4">
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-secondary" wire:click="rango('hoy')">Próximos 14 días</button>
                    <button type="button" class="btn btn-outline-secondary" wire:click="rango('semana')">Esta semana</button>
                    <button type="button" class="btn btn-outline-secondary" wire:click="rango('mes')">Este mes</button>
                    <button type="button" class="btn btn-outline-secondary" wire:click="rango('mes_ant')">Mes anterior</button>
                </div>
            </div>
            <div class="col-6 col-md-2"><label class="form-label small mb-0">Máquina</label>
                <select class="form-select form-select-sm" wire:model.live="serie"><option value="">Todas</option>@foreach($series as $s => $n)<option value="{{ $s }}">{{ $n }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><label class="form-label small mb-0">Medio</label>
                <select class="form-select form-select-sm" wire:model.live="medio"><option value="">Todos</option><option value="debito">Débito</option><option value="credito">Crédito</option></select></div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        @foreach($kpis as [$titulo, $valor, $sub])
            <div class="col-6 col-lg"><div class="kpi-card h-100"><div class="kpi-value">{{ $valor }}</div><div class="kpi-label">{{ $titulo }}</div><div class="small" style="color:#849486;">{{ $sub }}</div></div></div>
        @endforeach
    </div>

    @if($sinFecha['n'] > 0)
        <div class="alert alert-warning py-2">Hay {{ $sinFecha['n'] }} ventas con tarjeta ({{ $clp($sinFecha['monto']) }}) de los últimos 60 días que Haulmer todavía no informa con fecha de abono; aparecerán aquí cuando la tengan.</div>
    @endif

    <div class="admin-panel mb-3">
        <h5 class="px-3 pt-3">Abonos por fecha</h5>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Fecha de abono</th><th class="text-end">Ventas</th><th class="text-end">Venta bruta</th><th class="text-end">Comisión</th><th class="text-end">Total abonado (neto)</th><th style="min-width:180px">&nbsp;</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                @forelse($dias as $d)
                    @php($c = \Illuminate\Support\Carbon::parse($d['fecha']))
                    <tr wire:key="d{{ $d['fecha'] }}" @class(['table-active' => $fechaSel === $d['fecha']]) style="cursor:pointer" wire:click="ver('{{ $d['fecha'] }}')">
                        <td class="cell-main">{{ $c->format('d-m-Y') }} <span class="text-muted small">{{ $diasSem[$c->dayOfWeekIso] }}</span></td>
                        <td class="text-end">{{ $d['n'] }}@if($d['cuotas'] > $d['n']) <span class="text-muted small">({{ $d['cuotas'] }} cuotas)</span>@endif</td>
                        <td class="text-end">{{ $clp($d['bruto']) }}</td>
                        <td class="text-end">{{ $clp($d['comision']) }}</td>
                        <td class="text-end cell-main">{{ $clp($d['neto']) }}</td>
                        <td><div style="background:#e7e1cb;border-radius:4px;height:10px"><div style="width:{{ round($d['neto'] / $maxNeto * 100) }}%;background:{{ $d['abonado'] ? '#1f4d36' : '#c9a227' }};height:10px;border-radius:4px"></div></div></td>
                        <td><span class="badge {{ $d['abonado'] ? 'text-bg-success' : 'text-bg-warning' }}">{{ $d['abonado'] ? 'Abonado' : 'Por abonar' }}</span></td>
                        <td class="text-end small text-muted">{{ $fechaSel === $d['fecha'] ? 'Ocultar detalle' : 'Ver detalle' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Sin abonos en el rango seleccionado.</td></tr>
                @endforelse
                </tbody>
                @if($dias->count())
                    <tfoot><tr class="fw-bold"><td>Total</td><td class="text-end">{{ $r['total']['n'] }}</td><td class="text-end">{{ $clp($r['total']['bruto']) }}</td><td class="text-end">{{ $clp($r['total']['comision']) }}</td><td class="text-end">{{ $clp($r['total']['neto']) }}</td><td colspan="3"></td></tr></tfoot>
                @endif
            </table>
        </div>
        <p class="small text-muted px-3 pb-3 mb-0">Haz clic en una fecha para ver las ventas que componen ese depósito. Las ventas con tarjeta en cuotas aparecen en cada fecha de abono con la parte que corresponde; la comisión se reparte en proporción al monto de cada cuota. Las ventas en efectivo no tienen abono.</p>
    </div>

    @if($fechaSel)
        @php($det = $this->detalle)
        <div class="admin-panel mb-3" wire:key="detalle-{{ $fechaSel }}">
            <div class="d-flex flex-wrap align-items-center gap-2 px-3 pt-3">
                <h5 class="mb-0 me-auto">Detalle del abono del {{ \Illuminate\Support\Carbon::parse($fechaSel)->format('d-m-Y') }}</h5>
                <span class="small">{{ $det->count() }} movimientos · Bruto {{ $clp($det->sum('bruto')) }} · Comisión {{ $clp($det->sum('comision')) }} · <strong>Depósito {{ $clp($det->sum('neto')) }}</strong></span>
                <a class="btn btn-sm btn-outline-verde" href="{{ route('haulmer.abonos.excel', ['desde' => $desde, 'hasta' => $hasta, 'serie' => $serie, 'medio' => $medio]) }}">Exportar Excel</a>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Fecha venta</th><th>Máquina</th><th>Secuencia</th><th>Medio</th><th>Cuota</th><th class="text-end">Monto venta</th><th class="text-end">Bruto abonado</th><th class="text-end">Comisión</th><th class="text-end">Neto</th><th>Venta caja</th><th>Documento</th></tr></thead>
                    <tbody>
                    @foreach($det as $x)
                        <tr wire:key="x{{ $x['tx_id'] }}-{{ $x['cuota'] }}">
                            <td>{{ $x['fecha_venta']->format('d-m H:i') }}</td>
                            <td>{{ $x['maquina'] }}</td>
                            <td class="small">{{ $x['secuencia'] }}</td>
                            <td>{{ $medios[$x['medio']] ?? $x['medio'] }}</td>
                            <td>{{ $x['cuotas'] > 1 ? $x['cuota'] . ' de ' . $x['cuotas'] : '—' }}</td>
                            <td class="text-end">{{ $clp($x['monto_venta']) }}</td>
                            <td class="text-end">{{ $clp($x['bruto']) }}</td>
                            <td class="text-end">{{ $clp($x['comision']) }}</td>
                            <td class="text-end cell-main">{{ $clp($x['neto']) }}</td>
                            <td>@if($x['pedido_id'])N° {{ $x['pedido_id'] }}@if($x['caja_id']) · caja {{ $x['caja_id'] }}@endif @else <span class="badge text-bg-warning">Sin conciliar</span>@endif</td>
                            <td class="small">{{ $x['documento'] ?: '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr class="fw-bold"><td colspan="5">Total del depósito</td><td class="text-end">{{ $clp($det->sum('monto_venta')) }}</td><td class="text-end">{{ $clp($det->sum('bruto')) }}</td><td class="text-end">{{ $clp($det->sum('comision')) }}</td><td class="text-end">{{ $clp($det->sum('neto')) }}</td><td colspan="2"></td></tr></tfoot>
                </table>
            </div>
        </div>
    @endif
</div>
