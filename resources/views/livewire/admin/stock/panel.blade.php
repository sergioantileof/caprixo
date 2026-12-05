@php
    $p = $this->panel;
    $k = $p['kpis'];
    $clp = fn ($n) => '$' . number_format($n, 0, ',', '.');
    $num = fn ($n) => number_format($n, 0, ',', '.');
    $cant = fn ($n) => rtrim(rtrim(number_format($n, 3, ',', '.'), '0'), ',');
@endphp
<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Stock / <span>Panel</span></p>
            <h1>Panel de stock</h1>
            <p>Valor del inventario, alertas de reposición y movimiento de entradas y salidas.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge-estado badge-pagado" style="font-size:0.78rem;" wire:loading.class="badge-pendiente">
                <span wire:loading.remove wire:target="rango,fechaDesde,fechaHasta">{{ $this->fechas[0]->format('d-m-Y') }} → {{ $this->fechas[1]->format('d-m-Y') }}</span>
                <span wire:loading wire:target="rango,fechaDesde,fechaHasta">Actualizando...</span>
            </span>
            <button type="button" class="btn-caprixo" wire:click="exportar" wire:loading.attr="disabled" wire:target="exportar">
                <span wire:loading.remove wire:target="exportar">Exportar a Excel</span><span wire:loading wire:target="exportar">Generando...</span>
            </button>
        </div>
    </div>
    @include('partials.stock-menu')

    @if ($k['sin_conteo'] > 0)
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><strong>{{ $num($k['sin_conteo']) }}</strong> ítems aún no tienen conteo inicial: su stock no se calcula ni se valoriza.</span>
            <a href="{{ route('stock.conteo') }}?soloSinConteo=1" class="btn-outline-verde px-3 text-decoration-none">Hacer conteo inicial</a>
        </div>
    @endif

    {{-- ===== FILTRO DE FECHAS (movimientos) ===== --}}
    <div class="admin-panel p-3 mb-3">
        <div class="d-flex flex-wrap gap-2 align-items-end">
            @foreach (['hoy' => 'Hoy', 'semana' => '7 días', 'treinta' => '30 días', 'mes' => 'Mes en curso', 'mesAnterior' => 'Mes anterior', 'anio' => 'Año en curso'] as $clave => $etiqueta)
                <button type="button" class="{{ $rangoActivo === $clave ? 'btn-caprixo' : 'btn-outline-verde' }} px-3" wire:click="rango('{{ $clave }}')">{{ $etiqueta }}</button>
            @endforeach
            <div class="ms-lg-3"><label class="form-label small mb-1" for="sp_d">Desde</label><input type="date" class="form-control" id="sp_d" wire:model.live="fechaDesde"></div>
            <div><label class="form-label small mb-1" for="sp_h">Hasta</label><input type="date" class="form-control" id="sp_h" wire:model.live="fechaHasta"></div>
        </div>
        <p class="small mt-2 mb-0" style="color:#849486;">El rango afecta a los gráficos de entradas y salidas; el valor del inventario y las alertas son del stock actual. Valores en CLP netos.</p>
    </div>

    {{-- ===== KPIs ===== --}}
    <div class="row g-3 mb-3">
        @foreach ([
            ['Valor del inventario', $clp($k['valor']), 'neto, stock actual', 'verde'],
            ['Ítems controlados', $num($k['items']), 'materias primas y productos', 'dorado'],
            ['Bajo el mínimo', $num($k['bajo']), 'reponer pronto', 'rojo'],
            ['Sin stock', $num($k['sin_stock']), 'stock cero o negativo', 'rojo'],
            ['Entradas del período', $clp($k['entradas']), 'valorizadas a costo', 'verde'],
            ['Salidas del período', $clp($k['salidas']), 'valorizadas a costo', 'dorado'],
        ] as [$etiqueta, $valor, $nota, $color])
            <div class="col-sm-6 col-xl-2">
                <div class="kpi-card">
                    <div class="kpi-top"><div class="kpi-icon {{ $color }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg></div></div>
                    <div class="kpi-value">{{ $valor }}</div>
                    <div class="kpi-label">{{ $etiqueta }}</div>
                    <div class="small" style="color:#849486;">{{ $nota }}</div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ===== GRÁFICOS ===== --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Entradas y salidas por día</h2></div>
                <div wire:ignore style="position:relative;height:280px;"><canvas id="chartStockDia"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Valor del stock por categoría</h2></div>
                <div wire:ignore style="position:relative;height:280px;"><canvas id="chartStockTipo"></canvas></div>
            </div>
        </div>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Entradas y salidas por mes</h2></div>
                <div wire:ignore style="position:relative;height:300px;"><canvas id="chartStockMes"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Mayor valor en stock (top 10)</h2></div>
                <div wire:ignore style="position:relative;height:300px;"><canvas id="chartStockTop"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Mayor consumo del período (top 10)</h2></div>
                <div wire:ignore style="position:relative;height:300px;"><canvas id="chartStockConsumo"></canvas></div>
            </div>
        </div>
    </div>

    {{-- ===== ALERTAS ===== --}}
    <div class="admin-panel">
        <div class="admin-panel-head d-flex justify-content-between align-items-center">
            <h2>Alertas de reposición</h2>
            <a href="{{ route('stock.inventario') }}?estado=bajo" class="btn-outline-verde px-3 text-decoration-none">Ver inventario</a>
        </div>
        @if (count($p['alertas']))
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Ítem</th><th>Categoría</th><th style="text-align:right;">Stock</th><th style="text-align:right;">Mínimo</th><th>Estado</th></tr></thead>
                    <tbody>
                        @foreach ($p['alertas'] as $a)
                            <tr>
                                <td class="cell-main">{{ $a['nombre'] }}</td>
                                <td>{{ \App\Services\StockCalculator::CATEGORIAS_ITEM[$a['categoria']] ?? $a['categoria'] }}</td>
                                <td style="text-align:right;{{ $a['stock'] <= 0 ? 'color:#8f1f1f;' : '' }}" class="cell-main">{{ $cant($a['stock']) }} {{ $a['unidad'] }}</td>
                                <td style="text-align:right;">{{ $a['minimo'] > 0 ? $cant($a['minimo']) : '—' }}</td>
                                <td><span class="badge-estado {{ $a['estado'] === 'bajo' ? 'badge-pendiente' : 'badge-inactivo' }}">{{ \App\Services\StockCalculator::ESTADOS[$a['estado']] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="px-3 pb-3 mb-0" style="color:#849486;">Sin alertas: ningún ítem activo está bajo el mínimo ni sin stock.</p>
        @endif
    </div>
</div>

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            const clp = v => '$' + Number(v).toLocaleString('es-CL');
            const colores = ['#004B26', '#C9911B', '#BE0814', '#00311C', '#7a9a85', '#e4c07a', '#8f1f1f', '#2c4a70'];
            const charts = {};

            function dibujar(id, config) {
                const el = document.getElementById(id);
                if (!el) return;
                if (charts[id]) charts[id].destroy();
                charts[id] = new Chart(el, config);
            }

            const ejeClp = { y: { beginAtZero: true, ticks: { callback: v => clp(v) } } };
            const tooltipClp = { callbacks: { label: c => (c.dataset.label ? c.dataset.label + ': ' : '') + clp(c.parsed.y ?? c.parsed.x ?? c.parsed) } };
            const barrasAgrupadas = d => ({
                type: 'bar',
                data: { labels: d.labels, datasets: [
                    { label: 'Entradas', data: d.entradas, backgroundColor: '#004B26', borderRadius: 4 },
                    { label: 'Salidas', data: d.salidas, backgroundColor: '#C9911B', borderRadius: 4 },
                ] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, tooltip: tooltipClp }, scales: ejeClp }
            });
            const barrasHorizontales = (d, color) => ({
                type: 'bar',
                data: { labels: d.labels, datasets: [{ data: d.valor, backgroundColor: color, borderRadius: 4 }] },
                options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => clp(c.parsed.x) } } },
                    scales: { x: { beginAtZero: true, ticks: { callback: v => clp(v) } } } }
            });

            function render(d) {
                dibujar('chartStockDia', barrasAgrupadas(d.dia));
                dibujar('chartStockMes', barrasAgrupadas(d.mes));
                dibujar('chartStockTipo', { type: 'doughnut', data: { labels: d.tipo.labels, datasets: [{ data: d.tipo.valor, backgroundColor: colores }] },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => c.label + ': ' + clp(c.parsed) } } } } });
                dibujar('chartStockTop', barrasHorizontales(d.stock, '#004B26'));
                dibujar('chartStockConsumo', barrasHorizontales(d.consumo, '#C9911B'));
            }

            render(@json($this->graficos()));

            function escuchar() {
                if (window.__stockGraficosOff) window.__stockGraficosOff();
                window.__stockGraficosOff = Livewire.on('stock-graficos', (e) => render(e.datos ?? e[0]?.datos ?? e));
            }
            if (window.Livewire) escuchar(); else document.addEventListener('livewire:init', escuchar);
        })();
    </script>
@endpush
