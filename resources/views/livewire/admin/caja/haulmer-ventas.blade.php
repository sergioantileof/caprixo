@php
    $f = $this->filtros;
    $ind = $this->indicadores;
    $t = $ind['total'];
    $caja = $ind['caja'];
    $clp = fn ($n) => '$' . number_format((float) $n, 0, ',', '.');
    $num = fn ($n) => number_format((float) $n, 0, ',', '.');
    $medios = \App\Models\HaulmerTransaccion::MEDIOS;
    $detalle = $this->detalle;
    $pctConc = ($t['n'] ?? 0) > 0 ? round($ind['conciliadas']['n'] / $t['n'] * 100) : 0;
    // Cuadratura POS vs caja de todos los medios que pasan por el POS (débito, crédito y efectivo)
    $cuad = $this->cuadratura;
    $dif = $cuad['dif'];
    $difDetalle = collect($cuad['filas'])->filter(fn ($r) => $r['dif'] !== null && round($r['dif']) != 0)
        ->map(fn ($r, $m) => ($medios[$m] ?? ucfirst($m)) . ' ' . ($r['dif'] > 0 ? '+' : '−') . $clp(abs($r['dif'])))->implode(' · ');
    $badge = ['pendiente' => 'text-bg-warning', 'automatica' => 'text-bg-success', 'manual' => 'text-bg-info', 'ignorada' => 'text-bg-secondary'];
    $diasSemana = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];
    $kpis = [
        ['Ventas POS', $clp($t['monto']), $num($t['n']) . ' transacciones' . ($ind['no_completadas'] ? ' · ' . $ind['no_completadas'] . ' no completadas' : '')],
        ['Ticket promedio', $clp($ind['ticket']), 'por transacción'],
        ['Comisiones', $clp($t['comision']), 'Neto a recibir ' . $clp($t['neto'])],
        ['Conciliadas', $pctConc . '%', $num($ind['conciliadas']['n']) . ' · ' . $clp($ind['conciliadas']['monto'])],
        ['Pendientes de conciliar', $num($ind['pendientes']['n']), $clp($ind['pendientes']['monto'])],
        ['Diferencia POS vs caja', ($dif > 0 ? '+' : ($dif < 0 ? '−' : '')) . $clp(abs($dif)), 'POS ' . $clp($cuad['pos']) . ' · Caja ' . $clp($cuad['caja']) . ($difDetalle ? ' · ' . $difDetalle : ' · cuadra')],
    ];
@endphp
<div @if($sync['en_curso']) wire:poll.4s @endif>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Ventas / <span>Ventas POS (Haulmer)</span></p>
            <h1>Ventas con máquinas POS</h1>
            <p>Transacciones leídas desde Haulmer y conciliadas con las ventas registradas en caja.</p>
        </div>
        <a class="btn-caprixo px-3" style="text-decoration:none;" href="{{ route('haulmer.abonos') }}">Dashboard de abonos</a>
    </div>

    {{-- ============ Estado del proceso ============ --}}
    <div class="admin-panel mb-3">
        <div class="px-3 py-2 d-flex flex-wrap align-items-center gap-2">
            <div class="me-auto small">
                @if($sync['en_curso'])
                    <span class="spinner-border spinner-border-sm me-1"></span> Sincronizando con Haulmer… <span class="text-muted">{{ $sync['progreso'] }}</span>
                @elseif($sync['at'])
                    Última lectura: <strong>{{ \Illuminate\Support\Carbon::parse($sync['at'])->format('d-m-Y H:i') }}</strong>
                    · <span class="{{ $sync['estado'] === 'ok' ? 'text-success' : 'text-danger' }}">{{ $sync['mensaje'] }}</span>
                @else
                    Aún no se ha leído ninguna transacción.
                @endif
                <br><span class="text-muted">Proceso cada 30 min,
                    @if($horario['activo']) de {{ $horario['inicio'] }} a {{ $horario['fin'] }} ({{ collect($horario['dias'])->map(fn ($d) => $diasSemana[$d] ?? $d)->implode(', ') }}) @else <strong>desactivado</strong> @endif
                    · Máquinas: {{ collect($series)->map(fn ($n, $s) => $n . ' (' . $s . ')')->implode(', ') ?: 'ninguna declarada' }}</span>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="$toggle('mostrarAjustes')">Horario</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="$toggle('mostrarHistorico')" @disabled($sync['en_curso'])>Cargar histórico</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="conciliar" wire:loading.attr="disabled">Conciliar pendientes</button>
            <button type="button" class="btn-caprixo px-3 py-1" wire:click="sincronizar" wire:loading.attr="disabled" @disabled($sync['en_curso'])>Sincronizar ahora</button>
        </div>
        @if($mostrarHistorico)
            <div class="px-3 pb-3 pt-2" style="border-top:1px solid #e5dfc6;">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-md-2"><label class="form-label small mb-0">Desde</label><input type="date" class="form-control form-control-sm" wire:model="histDesde"></div>
                    <div class="col-6 col-md-2"><label class="form-label small mb-0">Hasta</label><input type="date" class="form-control form-control-sm" wire:model="histHasta"></div>
                    <div class="col-12 col-md-3"><button type="button" class="btn btn-sm btn-outline-verde w-100" wire:click="cargarHistorico" wire:confirm="¿Cargar el histórico de todas las máquinas en ese rango?">Cargar y conciliar</button></div>
                    <div class="col-12 col-md-5 small text-muted">Se puede repetir sin problema: las transacciones que ya existen no se duplican y las conciliaciones hechas a mano se respetan.</div>
                </div>
            </div>
        @endif
        @if($mostrarAjustes)
            <div class="px-3 pb-3 pt-2" style="border-top:1px solid #e5dfc6;">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-2"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="ajA" wire:model="ajActivo"><label class="form-check-label small" for="ajA">Proceso activo</label></div></div>
                    <div class="col-6 col-md-2"><label class="form-label small mb-0">Desde (HH:MM)</label><input type="time" class="form-control form-control-sm" wire:model="ajInicio"></div>
                    <div class="col-6 col-md-2"><label class="form-label small mb-0">Hasta (HH:MM)</label><input type="time" class="form-control form-control-sm" wire:model="ajFin"></div>
                    <div class="col-12 col-md-4">
                        <label class="form-label small mb-0">Días</label>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($diasSemana as $n => $d)
                                <div class="form-check form-check-inline m-0"><input class="form-check-input" type="checkbox" id="aj{{ $n }}" value="{{ $n }}" wire:model="ajDias"><label class="form-check-label small" for="aj{{ $n }}">{{ $d }}</label></div>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-12 col-md-2"><button type="button" class="btn btn-sm btn-outline-verde w-100" wire:click="guardarAjustes">Guardar horario</button></div>
                </div>
            </div>
        @endif
    </div>

    {{-- ============ Filtros ============ --}}
    <div class="admin-panel mb-3">
        <div class="px-3 py-3">
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-2"><label class="form-label small mb-0">Desde</label><input type="date" class="form-control form-control-sm" wire:model.live="desde"></div>
                <div class="col-6 col-md-2"><label class="form-label small mb-0">Hasta</label><input type="date" class="form-control form-control-sm" wire:model.live="hasta"></div>
                <div class="col-12 col-md-4">
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary" wire:click="rango('hoy')">Hoy</button>
                        <button type="button" class="btn btn-outline-secondary" wire:click="rango('ayer')">Ayer</button>
                        <button type="button" class="btn btn-outline-secondary" wire:click="rango('semana')">Esta semana</button>
                        <button type="button" class="btn btn-outline-secondary" wire:click="rango('7')">7 días</button>
                        <button type="button" class="btn btn-outline-secondary" wire:click="rango('mes')">Este mes</button>
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">Máquina</label>
                    <select class="form-select form-select-sm" wire:model.live="serie" data-sin-buscar>
                        <option value="">Todas</option>
                        @foreach($series as $s => $n)<option value="{{ $s }}">{{ $n }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">Medio de pago</label>
                    <select class="form-select form-select-sm" wire:model.live="medio" data-sin-buscar>
                        <option value="">Todos</option>
                        @foreach($medios as $k => $n)<option value="{{ $k }}">{{ $n }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">Conciliación</label>
                    <select class="form-select form-select-sm" wire:model.live="conciliacion" data-sin-buscar>
                        <option value="">Todas</option>
                        <option value="conciliada">Conciliadas</option>
                        <option value="pendiente">Pendientes</option>
                        <option value="ignorada">Ignoradas</option>
                    </select>
                </div>
                <div class="col-12 col-md-4"><label class="form-label small mb-0">Buscar</label><input type="search" class="form-control form-control-sm" wire:model.live.debounce.400ms="buscar" placeholder="Folio, secuencia, monto o N° de venta"></div>
                <div class="col-12 col-md-6 d-flex gap-2 justify-content-md-end">
                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="limpiar">Limpiar</button>
                    <a class="btn btn-sm btn-outline-verde" href="{{ route('haulmer.excel', ['f' => $f]) }}">Exportar Excel</a>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ Indicadores ============ --}}
    <div class="row g-3 mb-3">
        @foreach($kpis as [$etq, $valor, $nota])
            <div class="col-6 col-xl-2">
                <div class="kpi-card">
                    <div class="kpi-value">{{ $valor }}</div>
                    <div class="kpi-label">{{ $etq }}</div>
                    <div class="small" style="color:#849486;">{{ $nota }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="admin-panel mb-3">
        <div class="admin-panel-head"><h2>Cuadratura POS vs caja por medio de pago</h2></div>
        <div class="px-3 pb-3 table-responsive">
            <table class="table table-sm admin-table mb-1">
                <thead><tr><th>Medio</th><th class="text-end">POS (trans.)</th><th class="text-end">POS monto</th><th class="text-end">Caja (ventas)</th><th class="text-end">Caja monto</th><th class="text-end">Diferencia</th></tr></thead>
                <tbody>
                @forelse($cuad['filas'] as $m => $r)
                    <tr wire:key="cuad-{{ $m }}">
                        <td>{{ $medios[$m] ?? ($m === 'tarjeta' ? 'Tarjeta (sin especificar)' : ucfirst($m)) }}@if(!$r['comparable']) <span class="small text-muted">· no pasa por POS</span>@endif</td>
                        <td class="text-end">{{ $num($r['pos']['n']) }}</td><td class="text-end">{{ $clp($r['pos']['monto']) }}</td>
                        <td class="text-end">{{ $num($r['caja']['n']) }}</td><td class="text-end">{{ $clp($r['caja']['monto']) }}</td>
                        <td class="text-end fw-semibold @if($r['dif'] !== null && round($r['dif']) != 0) text-danger @endif">
                            @if($r['dif'] === null) — @elseif(round($r['dif']) == 0) <span class="text-success">Cuadra</span> @else {{ $r['dif'] > 0 ? '+' : '−' }}{{ $clp(abs($r['dif'])) }} @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted">Sin movimientos en el período.</td></tr>
                @endforelse
                </tbody>
                <tfoot><tr class="fw-semibold"><td>Total</td><td></td><td class="text-end">{{ $clp($cuad['pos']) }}</td><td></td><td class="text-end">{{ $clp($cuad['caja']) }}</td>
                    <td class="text-end @if(round($dif) != 0) text-danger @endif">{{ round($dif) == 0 ? 'Cuadra' : ($dif > 0 ? '+' : '−') . $clp(abs($dif)) }}</td></tr></tfoot>
            </table>
            <p class="small text-muted mb-0">Esta tabla no depende de los filtros de la grilla (solo del rango de fechas). Positivo: el POS tiene más que la caja; negativo: la caja registra más que el POS. En efectivo es normal una diferencia si hay ventas que no se pasaron por la máquina; revísalas en la pestaña «Ventas de caja sin transacción POS».</p>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-5">
            <div class="admin-panel h-100">
                <div class="admin-panel-head"><h2>Medios de pago</h2></div>
                <div class="px-3 pb-3 table-responsive">
                    <table class="table table-sm admin-table mb-0">
                        <thead><tr><th>Medio</th><th class="text-end">Trans.</th><th class="text-end">Monto</th><th class="text-end">%</th><th class="text-end">Comisión</th></tr></thead>
                        <tbody>
                        @forelse($ind['por_medio'] as $m => $v)
                            <tr><td>{{ $medios[$m] ?? $m }}</td><td class="text-end">{{ $num($v['n']) }}</td><td class="text-end">{{ $clp($v['monto']) }}</td>
                                <td class="text-end">{{ $t['monto'] > 0 ? round($v['monto'] / $t['monto'] * 100) : 0 }}%</td><td class="text-end">{{ $clp($v['comision']) }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">Sin transacciones en el período.</td></tr>
                        @endforelse
                        </tbody>
                        @if($ind['por_medio'])<tfoot><tr class="fw-semibold"><td>Total</td><td class="text-end">{{ $num($t['n']) }}</td><td class="text-end">{{ $clp($t['monto']) }}</td><td></td><td class="text-end">{{ $clp($t['comision']) }}</td></tr></tfoot>@endif
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="admin-panel h-100">
                <div class="admin-panel-head"><h2>Por máquina</h2></div>
                <div class="px-3 pb-3 table-responsive">
                    <table class="table table-sm admin-table mb-0">
                        <thead><tr><th>Máquina</th><th class="text-end">Trans.</th><th class="text-end">Monto</th></tr></thead>
                        <tbody>
                        @forelse($ind['por_maquina'] as $s => $v)
                            <tr><td>{{ $v['nombre'] ?: $s }}<br><span class="small text-muted">{{ $s }}</span></td><td class="text-end">{{ $num($v['n']) }}</td><td class="text-end">{{ $clp($v['monto']) }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="text-muted">Sin transacciones.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-3">
            <div class="admin-panel h-100">
                <div class="admin-panel-head"><h2>Por día</h2></div>
                <div class="px-3 pb-3 table-responsive" style="max-height:230px;overflow:auto;">
                    <table class="table table-sm admin-table mb-0">
                        <thead><tr><th>Día</th><th class="text-end">Trans.</th><th class="text-end">Monto</th></tr></thead>
                        <tbody>
                        @forelse($ind['por_dia'] as $d => $v)
                            <tr><td>{{ \Illuminate\Support\Carbon::parse($d)->format('d-m') }} <span class="small text-muted">{{ $diasSemana[\Illuminate\Support\Carbon::parse($d)->dayOfWeekIso] }}</span></td><td class="text-end">{{ $num($v['n']) }}</td><td class="text-end">{{ $clp($v['monto']) }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="text-muted">Sin datos.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ Detalle / asociación ============ --}}
    @if($detalle)
        <div class="admin-panel mb-3" wire:key="detalle-{{ $detalle->id }}">
            <div class="admin-panel-head d-flex justify-content-between align-items-center">
                <h2>Transacción {{ $detalle->secuencia ?: '#' . $detalle->id }} · {{ $clp($detalle->monto) }}</h2>
                <button type="button" class="btn-close" aria-label="Cerrar" wire:click="ver({{ $detalle->id }})"></button>
            </div>
            <div class="px-3 pb-3">
                <div class="row g-3">
                    <div class="col-12 col-lg-4 small">
                        <div><strong>Fecha:</strong> {{ $detalle->fecha_pago->format('d-m-Y H:i:s') }}</div>
                        <div><strong>Máquina:</strong> {{ $detalle->maquina }} ({{ $detalle->serie }})</div>
                        <div><strong>Tipo POS:</strong> {{ $detalle->tipo }} · {{ $medios[$detalle->medio] ?? $detalle->medio }}</div>
                        <div><strong>Estado POS:</strong> {{ $detalle->estado }} · Sale ID: {{ $detalle->sale_id }}</div>
                        <div><strong>Comisión:</strong> {{ $clp($detalle->comision) }} · Sin comisión: {{ $clp($detalle->monto_sin_comision ?? $detalle->monto - $detalle->comision) }}</div>
                        @if($detalle->items)
                            <div class="mt-2"><strong>Ítems informados:</strong>
                                <ul class="mb-0">@foreach($detalle->items as $it)<li>{{ $it['quantity'] ?? 1 }} × {{ $it['name'] ?? '—' }} {{ isset($it['price']) ? '(' . $clp($it['price']) . ')' : '' }}</li>@endforeach</ul>
                            </div>
                        @endif
                        @if($detalle->abonos)
                            <div class="mt-2"><strong>Abonos:</strong>
                                <ul class="mb-0">@foreach($detalle->abonos as $a)<li>Cuota {{ $a['installmentNumber'] ?? '-' }}: {{ $clp($a['amount'] ?? 0) }} · {{ ($a['paymentDate'] ?? '') ?: 'sin fecha' }} · {{ $a['reconciliationId'] ?? '' }}</li>@endforeach</ul>
                            </div>
                        @endif
                    </div>
                    <div class="col-12 col-lg-8">
                        <p class="fw-semibold mb-1">Documento (boleta / factura)</p>
                        <div class="row g-2 align-items-end mb-3">
                            <div class="col-5 col-md-3"><label class="form-label small mb-0">Tipo</label>
                                <select class="form-select form-select-sm" wire:model="docTipo" data-sin-buscar><option value="boleta">Boleta</option><option value="factura">Factura</option></select></div>
                            <div class="col-7 col-md-5"><label class="form-label small mb-0">Folio</label><input type="text" maxlength="30" class="form-control form-control-sm" wire:model="docFolio" placeholder="N° del documento"></div>
                            <div class="col-12 col-md-4"><button type="button" class="btn btn-sm btn-outline-verde w-100" wire:click="guardarDocumento({{ $detalle->id }})">Guardar documento</button></div>
                        </div>

                        <p class="fw-semibold mb-1">Venta en caja</p>
                        @if($detalle->pedido_id)
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge {{ $badge[$detalle->conciliacion] ?? 'text-bg-light' }}">{{ \App\Models\HaulmerTransaccion::CONCILIACION[$detalle->conciliacion] }}</span>
                                <span>Venta <strong>#{{ $detalle->pedido_id }}</strong>@if($detalle->diferencia_minutos !== null) · diferencia de hora {{ $detalle->diferencia_minutos }} min @endif</span>
                                @if($detalle->observacion)<span class="small text-warning">⚠ {{ $detalle->observacion }}.@if(!$detalle->medio_caja_original) Corrige el medio de pago de la venta en caja para que cuadre por medio.@endif</span>@endif
                                <button type="button" class="btn btn-sm btn-outline-danger" wire:click="desasociar({{ $detalle->id }})" wire:confirm="¿Quitar la asociación con la venta?">Quitar asociación</button>
                            </div>
                        @else
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <span class="badge {{ $badge[$detalle->conciliacion] ?? 'text-bg-light' }}">{{ \App\Models\HaulmerTransaccion::CONCILIACION[$detalle->conciliacion] }}</span>
                                <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="abrirAsociar({{ $detalle->id }})">Buscar venta para asociar</button>
                                @if($detalle->conciliacion === 'ignorada')
                                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="ignorar({{ $detalle->id }}, false)">Volver a pendiente</button>
                                @else
                                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="ignorar({{ $detalle->id }})" wire:confirm="¿Ignorar esta transacción? No contará como pendiente.">Ignorar</button>
                                @endif
                            </div>
                            @if($asociarId === $detalle->id)
                                <div class="table-responsive">
                                    <table class="table table-sm admin-table mb-0">
                                        <thead><tr><th>Venta</th><th>Fecha</th><th>Medio</th><th class="text-end">Monto</th><th></th></tr></thead>
                                        <tbody>
                                        @forelse($this->candidatos as $c)
                                            <tr wire:key="cand-{{ $c->pedido_id }}-{{ $c->pago_id }}">
                                                <td>#{{ $c->pedido_id }} @if($c->caja_id)<span class="small text-muted">caja {{ $c->caja_id }}</span>@endif</td>
                                                <td>{{ \Illuminate\Support\Carbon::parse($c->fecha)->format('d-m H:i') }}</td>
                                                <td @class(['text-warning' => !in_array($c->medio, [$detalle->medio, 'tarjeta'], true)])>{{ ucfirst($c->medio) }}</td>
                                                <td class="text-end @if((int) round($c->monto) !== (int) round($detalle->monto)) text-danger @endif">{{ $clp($c->monto) }}</td>
                                                <td class="text-end"><button type="button" class="btn btn-sm btn-outline-verde py-0" wire:click="asociar({{ $detalle->id }}, {{ $c->pedido_id }}, {{ $c->pago_id ?: 'null' }})">Asociar</button></td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="text-muted">No hay ventas de caja sin asociar cerca de esa hora.</td></tr>
                                        @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                <p class="small text-muted mb-0">En rojo: el monto no coincide con la transacción.</p>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ Grilla ============ --}}
    <div class="admin-panel">
        <div class="admin-panel-head d-flex flex-wrap justify-content-between align-items-center gap-2">
            <ul class="nav nav-pills nav-sm">
                <li class="nav-item"><button type="button" class="nav-link py-1 @if($vista === 'pos') active @endif" wire:click="$set('vista', 'pos')">Transacciones POS</button></li>
                <li class="nav-item"><button type="button" class="nav-link py-1 @if($vista === 'sin_pos') active @endif" wire:click="$set('vista', 'sin_pos')">Ventas de caja sin transacción POS ({{ $caja['sin_pos_n'] }} · {{ $clp($caja['sin_pos_monto']) }})</button></li>
            </ul>
        </div>
        <div class="px-3 pb-3 table-responsive">
            @if($vista === 'pos')
                <table class="table table-sm admin-table align-middle mb-2">
                    <thead><tr><th>Fecha</th><th>Máquina</th><th>Secuencia</th><th>Medio</th><th class="text-end">Monto</th><th class="text-end">Comisión</th><th>Estado POS</th><th>Venta</th><th>Documento</th><th>Conciliación</th><th>Abono</th><th></th></tr></thead>
                    <tbody>
                    @forelse($grilla as $r)
                        <tr wire:key="tx-{{ $r->id }}" @class(['table-active' => $detalleId === $r->id])>
                            <td>{{ $r->fecha_pago->format('d-m H:i') }}</td>
                            <td>{{ $r->maquina }}</td>
                            <td>{{ $r->secuencia }}</td>
                            <td>{{ $medios[$r->medio] ?? $r->medio }}</td>
                            <td class="text-end fw-semibold">{{ $clp($r->monto) }}</td>
                            <td class="text-end">{{ $clp($r->comision) }}</td>
                            <td>@if($r->completada()) <span class="text-success">Completada</span> @else <span class="text-danger">{{ $r->estado ?: '—' }}</span> @endif</td>
                            <td>@if($r->pedido_id)#{{ $r->pedido_id }}@if($r->caja_id) <span class="small text-muted">c{{ $r->caja_id }}</span>@endif @else <span class="text-muted">—</span> @endif</td>
                            <td>@if($r->documento_folio){{ ucfirst($r->documento_tipo ?: 'boleta') }} {{ $r->documento_folio }}@else <span class="text-muted">—</span>@endif</td>
                            <td><span class="badge {{ $badge[$r->conciliacion] ?? 'text-bg-light' }}">{{ \App\Models\HaulmerTransaccion::CONCILIACION[$r->conciliacion] ?? $r->conciliacion }}</span>
                                @if($r->observacion)<span class="text-warning ms-1" title="{{ $r->observacion }}" style="cursor:help;">⚠</span>@endif</td>
                            <td class="small">{{ $r->abono_fecha?->format('d-m-Y') ?: '—' }}</td>
                            <td class="text-end"><button type="button" class="btn btn-sm btn-outline-secondary py-0" wire:click="ver({{ $r->id }})">Ver</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="12" class="text-muted py-3">No hay transacciones con estos filtros. Usa «Sincronizar ahora» para leerlas desde Haulmer.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                {{ $grilla->links() }}
            @else
                <p class="small text-muted mt-2">Ventas registradas en caja con débito, crédito, tarjeta o efectivo que no tienen una transacción POS asociada (un cobro aún no leído, un monto distinto, o en efectivo una venta que no se pasó por la máquina). Se muestran las 100 más recientes.</p>
                <table class="table table-sm admin-table mb-0">
                    <thead><tr><th>Venta</th><th>Caja</th><th>Fecha</th><th>Medio</th><th class="text-end">Monto</th><th>Documento</th></tr></thead>
                    <tbody>
                    @forelse($caja['sin_pos'] as $c)
                        <tr wire:key="sp-{{ $c->pedido_id }}-{{ $c->pago_id }}">
                            <td>#{{ $c->pedido_id }}</td><td>{{ $c->caja_id ?: '—' }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($c->fecha)->format('d-m H:i') }}</td><td>{{ ucfirst($c->medio) }}</td>
                            <td class="text-end">{{ $clp($c->monto) }}</td><td>{{ $c->documento_folio ? ucfirst($c->documento_tipo ?: 'boleta') . ' ' . $c->documento_folio : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted py-3">Todas las ventas con tarjeta del período tienen su transacción POS. 🎉</td></tr>
                    @endforelse
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>
