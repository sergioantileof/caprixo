@php
    $p = $this->panel;
    $t = $p['totales'];
    $clp = fn ($n) => '$' . number_format((float) $n, 0, ',', '.');
    $num = fn ($n) => number_format((float) $n, 0, ',', '.');
    $cant = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
    $var = fn ($a, $b) => \App\Services\EstadisticasCompras::variacion($a, $b);
    $vNeto = $p['previo'] ? $var($t['neto'], $p['previo']['neto']) : null;
    $vDocs = $p['previo'] ? $var($t['docs'], $p['previo']['docs']) : null;
    $stk = $this->stock;
    $glab = ['dia' => 'diaria', 'semana' => 'semanal', 'mes' => 'mensual'][$p['granularidad']];
    $totalProv = max(1, array_sum(array_column($p['proveedores'], 'neto')));
    $badge = function ($v, $invertir = true) {
        if ($v === null) return '<span class="text-muted">sin período previo</span>';
        $sube = $v > 0;
        $color = $v == 0 ? '#849486' : (($sube && $invertir) ? '#BE0814' : '#2f8f5b');   // comprar más = gasto mayor
        return '<span style="color:' . $color . ';font-weight:600">' . ($sube ? '▲ ' : ($v < 0 ? '▼ ' : '')) . number_format(abs($v), 1, ',', '.') . '%</span> vs período anterior';
    };
@endphp
<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Compras / <span>Estadísticas</span></p>
            <h1>Estadísticas de compras</h1>
            <p>Cuánto se compra, qué se compra más, a quién y cómo está el stock. Valores en CLP netos.</p>
        </div>
        <span class="badge-estado badge-pagado" style="font-size:.78rem;" wire:loading.class="badge-pendiente">
            <span wire:loading.remove>{{ $this->fechas[0]->format('d-m-Y') }} → {{ $this->fechas[1]->format('d-m-Y') }}</span>
            <span wire:loading>Actualizando…</span>
        </span>
    </div>

    {{-- ===== Temporalidad ===== --}}
    <div class="admin-panel p-3 mb-3">
        <div class="d-flex flex-wrap gap-2 align-items-end">
            @foreach (\App\Services\EstadisticasCompras::RANGOS as $clave => $etiqueta)
                <button type="button" class="{{ $rangoActivo === $clave ? 'btn-caprixo' : 'btn-outline-verde' }} px-3" wire:click="rango('{{ $clave }}')">{{ $etiqueta }}</button>
            @endforeach
        </div>
        <div class="row g-2 mt-1 align-items-end">
            <div class="col-6 col-md-2"><label class="form-label small mb-1" for="es_d">Desde</label><input type="date" class="form-control form-control-sm" id="es_d" wire:model.live="fechaDesde"></div>
            <div class="col-6 col-md-2"><label class="form-label small mb-1" for="es_h">Hasta</label><input type="date" class="form-control form-control-sm" id="es_h" wire:model.live="fechaHasta"></div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Agrupar</label>
                <select class="form-select form-select-sm" wire:model.live="agrupar" data-sin-buscar>
                    <option value="auto">Automático ({{ $glab }})</option><option value="dia">Por día</option><option value="semana">Por semana</option><option value="mes">Por mes</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1">Qué compras mirar</label>
                <select class="form-select form-select-sm" wire:model.live="tipo" data-sin-buscar>
                    <option value="todos">Todas</option><option value="mp">Solo materias primas</option><option value="sp">Solo productos que se revenden</option><option value="in">Solo insumos</option><option value="ma">Solo maquinaria</option>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small mb-1">Ranking de ítems por</label>
                <select class="form-select form-select-sm" wire:model.live="orden" data-sin-buscar>
                    <option value="monto">Monto comprado</option><option value="cantidad">Cantidad comprada</option><option value="veces">Veces que se compró</option>
                </select>
            </div>
        </div>
    </div>

    {{-- ===== KPIs ===== --}}
    <div class="row g-3 mb-3">
        @foreach ([
            ['Comprado (neto)', $clp($t['neto']), $badge($vNeto), 'verde'],
            ['Total con IVA', $clp($t['total']), 'incluye impuestos', 'dorado'],
            ['Documentos', $num($t['docs']), $badge($vDocs, false), 'verde'],
            ['Ticket promedio', $clp($p['ticket']), 'neto por documento', 'dorado'],
            ['Proveedores', $num($t['proveedores']), 'con compras en el período', 'verde'],
            ['Valor del stock', $clp($stk['kpis']['valor']), 'neto, stock actual', 'dorado'],
        ] as [$etiqueta, $valor, $nota, $color])
            <div class="col-6 col-xl-2">
                <div class="kpi-card">
                    <div class="kpi-top"><div class="kpi-icon {{ $color }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg></div></div>
                    <div class="kpi-value">{{ $valor }}</div>
                    <div class="kpi-label">{{ $etiqueta }}</div>
                    <div class="small" style="color:#849486;">{!! $nota !!}</div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ===== Evolución + tipo ===== --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Evolución de las compras ({{ $glab }})</h2></div>
                <div class="p-3" wire:ignore style="position:relative;height:300px;"><canvas id="chartEvolucion"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Compras por categoría</h2></div>
                <div class="p-3" wire:ignore style="position:relative;height:300px;"><canvas id="chartTipos"></canvas></div>
            </div>
        </div>
    </div>

    {{-- ===== Ítems más comprados ===== --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-5">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Top 10 ítems por monto</h2></div>
                <div class="p-3" wire:ignore style="position:relative;height:380px;"><canvas id="chartItems"></canvas></div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Ítems más comprados</h2></div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead><tr><th>#</th><th>Ítem</th><th class="text-end">Cantidad</th><th class="text-end">Monto neto</th><th class="text-end">Veces</th><th class="text-end">Costo prom.</th><th>Última</th></tr></thead>
                        <tbody>
                        @forelse($p['items'] as $i => $it)
                            <tr wire:key="it-{{ $i }}">
                                <td>{{ $i + 1 }}</td>
                                <td><span class="cell-main">{{ $it['nombre'] }}</span><span class="cell-sub">{{ $it['tipo'] }}</span></td>
                                <td class="text-end">{{ $cant($it['cantidad']) }} <span class="text-muted small">{{ $it['unidad'] }}</span></td>
                                <td class="text-end fw-semibold">{{ $clp($it['neto']) }}</td>
                                <td class="text-end">{{ $it['veces'] }}</td>
                                <td class="text-end">{{ $clp($it['costo_prom']) }}</td>
                                <td class="small">{{ $it['ultima'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Sin compras en este período.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="small px-3 pb-2 mb-0" style="color:#849486;">«Cantidad» suma unidades de medida distintas (kilos, unidades…); compárala solo dentro del mismo ítem.</p>
            </div>
        </div>
    </div>

    {{-- ===== Proveedores y stock ===== --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Compras por proveedor</h2></div>
                <div class="p-3 pb-0" wire:ignore style="position:relative;height:260px;"><canvas id="chartProveedores"></canvas></div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead><tr><th>Proveedor</th><th class="text-end">Documentos</th><th class="text-end">Monto neto</th><th class="text-end">%</th></tr></thead>
                        <tbody>
                        @forelse($p['proveedores'] as $i => $pv)
                            <tr wire:key="pv-{{ $i }}"><td class="cell-main">{{ $pv['proveedor'] }}</td><td class="text-end">{{ $pv['docs'] }}</td><td class="text-end fw-semibold">{{ $clp($pv['neto']) }}</td><td class="text-end">{{ number_format($pv['neto'] / $totalProv * 100, 1, ',', '.') }}%</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Sin compras en este período.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="admin-panel">
                <div class="admin-panel-head d-flex justify-content-between align-items-center">
                    <h2>Stock: qué reponer</h2>
                    <a class="small" href="{{ route('stock.panel') }}">Ver panel de stock →</a>
                </div>
                <div class="row g-2 p-3 pb-1 text-center">
                    <div class="col-4"><div class="fs-4 fw-bold" style="color:#BE0814">{{ $stk['kpis']['sin_stock'] }}</div><div class="small text-muted">Sin stock</div></div>
                    <div class="col-4"><div class="fs-4 fw-bold" style="color:#C9911B">{{ $stk['kpis']['bajo'] }}</div><div class="small text-muted">Bajo el mínimo</div></div>
                    <div class="col-4"><div class="fs-4 fw-bold" style="color:#849486">{{ $stk['kpis']['sin_conteo'] }}</div><div class="small text-muted">Sin conteo inicial</div></div>
                </div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead><tr><th>Ítem</th><th class="text-end">Stock</th><th class="text-end">Mínimo</th><th>Estado</th></tr></thead>
                        <tbody>
                        @forelse($stk['alertas'] as $i => $a)
                            <tr wire:key="al-{{ $i }}">
                                <td class="cell-main">{{ $a['nombre'] }}</td>
                                <td class="text-end">{{ $cant($a['stock']) }} <span class="text-muted small">{{ $a['unidad'] }}</span></td>
                                <td class="text-end">{{ $cant($a['minimo']) }}</td>
                                <td><span class="badge-estado {{ $a['estado'] === 'sin_stock' ? 'badge-inactivo' : 'badge-pendiente' }}">{{ $a['estado'] === 'sin_stock' ? 'Sin stock' : 'Bajo mínimo' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Sin alertas: ningún ítem activo está bajo el mínimo ni sin stock.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Resumen por temporalidad (fijo) ===== --}}
    <div class="admin-panel mb-3">
        <div class="admin-panel-head"><h2>Resumen por temporalidad</h2></div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead><tr><th>Período</th><th class="text-end">Documentos</th><th class="text-end">Comprado (neto)</th><th class="text-end">Total con IVA</th><th class="text-end">Proveedores</th><th></th></tr></thead>
                <tbody>
                @foreach($this->temporalidades as $f)
                    <tr wire:key="tp-{{ $f['clave'] }}" @class(['table-active' => $rangoActivo === $f['clave']])>
                        <td class="cell-main">{{ $f['etiqueta'] }}</td>
                        <td class="text-end">{{ $num($f['docs']) }}</td>
                        <td class="text-end fw-semibold">{{ $clp($f['neto']) }}</td>
                        <td class="text-end">{{ $clp($f['total']) }}</td>
                        <td class="text-end">{{ $f['proveedores'] }}</td>
                        <td class="text-end"><a href="#" class="small" wire:click.prevent="rango('{{ $f['clave'] }}')">ver</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="small px-3 pb-2 mb-0" style="color:#849486;">Cuenta las compras vigentes (las mismas que suman al stock), según la fecha del documento.</p>
    </div>
</div>

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            const clp = v => '$' + Number(v).toLocaleString('es-CL');
            const colores = ['#004B26', '#C9911B', '#BE0814', '#00311C', '#7a9a85', '#e4c07a', '#8f1f1f', '#2c4a70', '#5b7f6b', '#b08a3e'];
            const charts = {};
            function dibujar(id, config) {
                const el = document.getElementById(id);
                if (!el) return;
                if (charts[id]) charts[id].destroy();
                charts[id] = new Chart(el, config);
            }
            const horizontal = (d, color) => ({
                type: 'bar',
                data: { labels: d.labels, datasets: [{ data: d.valor, backgroundColor: color, borderRadius: 4 }] },
                options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => clp(c.parsed.x) } } },
                    scales: { x: { beginAtZero: true, ticks: { callback: v => clp(v) } } } }
            });
            const dona = d => ({
                type: 'doughnut',
                data: { labels: d.labels, datasets: [{ data: d.valor, backgroundColor: colores }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => c.label + ': ' + clp(c.parsed) } } } }
            });

            function render(d) {
                dibujar('chartEvolucion', {
                    type: 'bar',
                    data: { labels: d.evolucion.labels, datasets: [
                        { type: 'bar', label: 'Comprado (neto)', data: d.evolucion.neto, backgroundColor: '#004B26', borderRadius: 4, yAxisID: 'y' },
                        { type: 'line', label: 'Documentos', data: d.evolucion.docs, borderColor: '#C9911B', backgroundColor: '#C9911B', tension: .25, yAxisID: 'y2' },
                    ] },
                    options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => c.dataset.label + ': ' + (c.dataset.yAxisID === 'y' ? clp(c.parsed.y) : c.parsed.y) } } },
                        scales: { y: { beginAtZero: true, ticks: { callback: v => clp(v) } }, y2: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 } } } }
                });
                dibujar('chartTipos', dona(d.tipos));
                dibujar('chartItems', horizontal(d.items, '#004B26'));
                dibujar('chartProveedores', horizontal(d.proveedores, '#C9911B'));
            }

            render(@json($this->graficos()));

            function escuchar() {
                if (window.__comprasGraficosOff) window.__comprasGraficosOff();
                window.__comprasGraficosOff = Livewire.on('compras-graficos', (e) => render(e.datos ?? e[0]?.datos ?? e));
            }
            if (window.Livewire) escuchar(); else document.addEventListener('livewire:init', escuchar);
        })();
    </script>
@endpush
