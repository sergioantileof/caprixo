@php
    $r = $this->reporte;
    $t = $r['totales'];
    $clp = fn ($n) => '$' . number_format($n, 0, ',', '.');
    $num = fn ($n) => number_format($n, 0, ',', '.');
    $pct = fn ($n) => number_format($n, 1, ',', '.') . '%';
    $productos = $this->productosFiltrados;
    $mostrados = $this->verTodos ? $productos : $productos->take(15);
    $periodos = collect($r['por_mes'])->pluck('etiqueta', 'periodo');
    $barra = fn ($p) => '<div style="height:6px;border-radius:3px;background:var(--crema-2);margin-top:4px;"><div style="height:6px;border-radius:3px;background:var(--verde);width:' . min(100, max(0, $p)) . '%;"></div></div>';
@endphp
<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / <span>Reporte de ventas</span></p>
            <h1>Reporte de ventas</h1>
            <p>Ventas por tramo de fecha, medio de pago, período, producto y categoría.</p>
        </div>
        <span class="badge-estado badge-pagado" style="font-size:0.78rem;" wire:loading.class="badge-pendiente">
            <span wire:loading.remove>{{ $this->fechas[0]->format('d-m-Y') }} → {{ $this->fechas[1]->format('d-m-Y') }}</span>
            <span wire:loading>Actualizando...</span>
        </span>
    </div>

    {{-- ===== FILTROS ===== --}}
    <div class="admin-panel p-3 mb-3">
        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach (['hoy' => 'Hoy', 'semana' => '7 días', 'treinta' => '30 días', 'mes' => 'Este mes', 'mesAnterior' => 'Mes anterior', 'anio' => 'Este año'] as $clave => $etiqueta)
                <button type="button" class="{{ $rangoActivo === $clave ? 'btn-caprixo' : 'btn-outline-verde' }} px-3" wire:click="rango('{{ $clave }}')">{{ $etiqueta }}</button>
            @endforeach
        </div>
        <div class="row g-2">
            <div class="col-6 col-lg-2">
                <label class="form-label small mb-1" for="rv_desde">Desde</label>
                <input type="date" class="form-control" id="rv_desde" wire:model.live="fechaDesde">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small mb-1" for="rv_hasta">Hasta</label>
                <input type="date" class="form-control" id="rv_hasta" wire:model.live="fechaHasta">
            </div>
            <div class="col-12 col-lg-4">
                <label class="form-label small mb-1" for="rv_estado">Estado del pedido</label>
                <select class="form-select" id="rv_estado" wire:model.live="estado">
                    @foreach (\App\Services\ReporteVentasService::ESTADOS as $clave => $e)
                        <option value="{{ $clave }}">{{ $e['etiqueta'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small mb-1" for="rv_medio">Medio de pago</label>
                <select class="form-select" id="rv_medio" wire:model.live="medioPago">
                    <option value="">Todos</option>
                    @foreach ($mediosPago as $m)
                        <option value="{{ $m }}">{{ \App\Services\ReporteVentasService::etiquetaMedioPago($m) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small mb-1" for="rv_entrega">Tipo de entrega</label>
                <select class="form-select" id="rv_entrega" wire:model.live="tipoEntrega">
                    <option value="">Todos</option>
                    @foreach ($tiposEntrega as $m)
                        <option value="{{ $m }}">{{ \App\Services\ReporteVentasService::etiquetaTipoEntrega($m) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- ===== KPIs ===== --}}
    <div class="row g-3 mb-3">
        @foreach ([
            ['Ventas totales', $clp($t['total']), $num($t['pedidos']) . ' pedidos', 'verde'],
            ['Ticket promedio', $clp($t['ticket_promedio']), 'por pedido', 'dorado'],
            ['Unidades vendidas', $num($t['unidades']), 'productos', 'verde'],
            ['Promedio diario', $clp($t['promedio_diario']), $num($t['dias_con_ventas']) . ' días con ventas', 'dorado'],
            ['Subtotal', $clp($t['subtotal']), 'antes de descuentos', 'verde'],
            ['Descuentos', $clp($t['descuento']), 'aplicados', 'rojo'],
        ] as [$etiqueta, $valor, $nota, $color])
            <div class="col-sm-6 col-xl-2">
                <div class="kpi-card">
                    <div class="kpi-top">
                        <div class="kpi-icon {{ $color }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="12" y1="1" x2="12" y2="23" />
                                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
                            </svg>
                        </div>
                    </div>
                    <div class="kpi-value">{{ $valor }}</div>
                    <div class="kpi-label">{{ $etiqueta }}</div>
                    <div class="small" style="color:#849486;">{{ $nota }}</div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ===== GRÁFICOS: DÍA Y MEDIO DE PAGO ===== --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Ventas por día</h2></div>
                <div wire:ignore style="position:relative;height:280px;"><canvas id="chartDia"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Ventas por medio de pago</h2></div>
                <div wire:ignore style="position:relative;height:280px;"><canvas id="chartMedios"></canvas></div>
            </div>
        </div>
    </div>

    {{-- ===== PERÍODO AÑO-MES ===== --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Resumen por período (año-mes)</h2></div>
                @if (count($r['por_mes']))
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr>
                                <th>Período</th><th style="text-align:right;">Pedidos</th><th style="text-align:right;">Unidades</th>
                                <th style="text-align:right;">Descuentos</th><th style="text-align:right;">Total</th><th style="text-align:right;">Variación</th>
                            </tr></thead>
                            <tbody>
                                @foreach ($r['por_mes'] as $m)
                                    <tr>
                                        <td class="cell-main">{{ $m['etiqueta'] }}</td>
                                        <td style="text-align:right;">{{ $num($m['pedidos']) }}</td>
                                        <td style="text-align:right;">{{ $num($m['unidades']) }}</td>
                                        <td style="text-align:right;">{{ $clp($m['descuento']) }}</td>
                                        <td style="text-align:right;" class="cell-main">{{ $clp($m['total']) }}</td>
                                        <td style="text-align:right;">
                                            @if ($m['variacion'] === null) <span class="cell-sub">--</span>
                                            @else <span style="color:{{ $m['variacion'] >= 0 ? '#1a5c34' : '#8f1f1f' }};font-weight:700;">{{ $m['variacion'] >= 0 ? '▲' : '▼' }} {{ number_format(abs($m['variacion']), 1, ',', '.') }}%</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-center py-4 mb-0" style="color:#849486;">Sin ventas en el período seleccionado.</p>
                @endif
            </div>
        </div>
        <div class="col-lg-5">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Ventas por mes</h2></div>
                <div wire:ignore style="position:relative;height:260px;"><canvas id="chartMeses"></canvas></div>
            </div>
        </div>
    </div>

    {{-- ===== MEDIO DE PAGO / ENTREGA / CATEGORÍA ===== --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Por medio de pago</h2></div>
                @forelse ($r['por_medio_pago'] as $m)
                    <div class="px-3 pb-3">
                        <div class="d-flex justify-content-between"><span class="cell-main">{{ $m['etiqueta'] }}</span><strong>{{ $clp($m['total']) }}</strong></div>
                        <div class="small d-flex justify-content-between" style="color:#849486;"><span>{{ $num($m['pedidos']) }} pedidos</span><span>{{ $pct($m['porcentaje']) }}</span></div>
                        {!! $barra($m['porcentaje']) !!}
                    </div>
                @empty
                    <p class="text-center py-4 mb-0" style="color:#849486;">Sin datos.</p>
                @endforelse
            </div>
        </div>
        <div class="col-lg-4">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Por tipo de entrega</h2></div>
                @forelse ($r['por_tipo_entrega'] as $m)
                    <div class="px-3 pb-3">
                        <div class="d-flex justify-content-between"><span class="cell-main">{{ $m['etiqueta'] }}</span><strong>{{ $clp($m['total']) }}</strong></div>
                        <div class="small d-flex justify-content-between" style="color:#849486;"><span>{{ $num($m['pedidos']) }} pedidos</span><span>{{ $pct($m['porcentaje']) }}</span></div>
                        {!! $barra($m['porcentaje']) !!}
                    </div>
                @empty
                    <p class="text-center py-4 mb-0" style="color:#849486;">Sin datos.</p>
                @endforelse
            </div>
        </div>
        <div class="col-lg-4">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Ventas por categoría</h2></div>
                <div wire:ignore style="position:relative;height:230px;"><canvas id="chartCategorias"></canvas></div>
            </div>
        </div>
    </div>

    {{-- ===== MÁS VENDIDOS POR CATEGORÍA ===== --}}
    <div class="admin-panel p-3 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 fw-bold mb-0" style="color:var(--verde-oscuro);">Productos más vendidos por categoría (top {{ \App\Services\ReporteVentasService::TOP_POR_CATEGORIA }})</h2>
            <div class="d-flex align-items-center gap-2">
                <label class="small mb-0" for="rv_orden">Ordenar por</label>
                <select class="form-select" id="rv_orden" style="width:auto;" wire:model.live="orden">
                    <option value="unidades">Unidades vendidas</option>
                    <option value="total">Monto vendido</option>
                </select>
            </div>
        </div>
        <div class="row g-3">
            @forelse ($this->topPorCategoria as $bloque)
                <div class="col-md-6 col-xl-4" wire:key="top-{{ $bloque['categoria']['id'] }}">
                    <div style="border:1px solid var(--crema-2);border-radius:12px;padding:1rem;height:100%;">
                        <div class="d-flex justify-content-between mb-2">
                            <strong style="color:var(--verde-oscuro);">{{ $bloque['categoria']['nombre'] }}</strong>
                            <span class="small" style="color:#849486;">{{ $clp($bloque['categoria']['total']) }}</span>
                        </div>
                        @foreach ($bloque['productos'] as $i => $p)
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span style="width:24px;height:24px;border-radius:50%;background:{{ $i === 0 ? 'var(--dorado)' : 'var(--verde)' }};color:var(--crema);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.72rem;flex:none;">{{ $i + 1 }}</span>
                                <div class="flex-grow-1" style="min-width:0;">
                                    <div class="cell-main text-truncate">{{ $p['nombre'] }}</div>
                                    <div class="cell-sub">{{ $num($p['unidades']) }} unid. · {{ $clp($p['total']) }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="text-center py-4 mb-0" style="color:#849486;">Sin ventas de productos en el período.</p>
            @endforelse
        </div>
    </div>

    {{-- ===== PRODUCTOS VENDIDOS ===== --}}
    <div class="admin-panel mb-3">
        <div class="admin-toolbar">
            <div class="admin-toolbar-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8" /><line x1="21" y1="21" x2="16.65" y2="16.65" /></svg>
                <input type="search" class="form-control" wire:model.live.debounce.300ms="busqueda" placeholder="Buscar producto...">
            </div>
            <select class="form-select" style="max-width:200px;" aria-label="Categoría" wire:model.live="categoria">
                <option value="">Todas las categorías</option>
                @foreach ($r['categorias'] as $c)
                    <option value="{{ $c['id'] }}">{{ $c['nombre'] }}</option>
                @endforeach
            </select>
            <button type="button" class="btn-outline-verde" wire:click="limpiarFiltrosProductos">Borrar filtros</button>
            <span class="small ms-auto" style="color:#849486;"><strong>{{ $productos->count() }}</strong> productos</span>
        </div>

        @if ($productos->count())
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr>
                        <th style="width:50px;">#</th><th>Producto</th><th>Categoría</th>
                        <th style="text-align:right;">Unidades</th><th style="text-align:right;">Ventas</th><th style="min-width:130px;">% del total</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($mostrados as $i => $p)
                            @php $porc = $p['total'] / $r['total_productos'] * 100; @endphp
                            <tr wire:key="prod-{{ $p['id'] }}">
                                <td class="cell-sub">{{ $i + 1 }}</td>
                                <td><div class="cell-main">{{ $p['nombre'] }}</div><div class="cell-sub">{{ $p['subcategoria'] }}</div></td>
                                <td>{{ $p['categoria'] }}</td>
                                <td style="text-align:right;">{{ $num($p['unidades']) }}</td>
                                <td style="text-align:right;" class="cell-main">{{ $clp($p['total']) }}</td>
                                <td>{{ $pct($porc) }} {!! $barra($porc) !!}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($productos->count() > 15)
                <div class="text-center p-3">
                    <button type="button" class="btn-outline-verde px-4" wire:click="$toggle('verTodos')">{{ $this->verTodos ? 'Ver menos' : 'Ver los ' . $productos->count() . ' productos' }}</button>
                </div>
            @endif
        @else
            <p class="text-center py-5 mb-0" style="color:#849486;">No hay productos vendidos con estos filtros.</p>
        @endif
    </div>

    {{-- ===== UNIDADES POR PRODUCTO Y MES ===== --}}
    @if ($periodos->count() && $productos->count())
        <div class="admin-panel mb-3">
            <div class="admin-panel-head"><h2>Unidades por producto y período (top 15)</h2></div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr>
                        <th>Producto</th>
                        @foreach ($periodos as $etiqueta)
                            <th style="text-align:right;white-space:nowrap;">{{ $etiqueta }}</th>
                        @endforeach
                        <th style="text-align:right;">Total</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($productos->take(15) as $p)
                            <tr wire:key="piv-{{ $p['id'] }}">
                                <td class="cell-main">{{ $p['nombre'] }}</td>
                                @foreach ($periodos as $periodo => $etiqueta)
                                    <td style="text-align:right;">{{ ($p['meses'][$periodo] ?? 0) ?: '·' }}</td>
                                @endforeach
                                <td style="text-align:right;" class="cell-main">{{ $num($p['unidades']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- ===== DETALLE POR DÍA ===== --}}
    <div class="admin-panel mb-3">
        <div class="admin-panel-head"><h2>Detalle por fecha</h2></div>
        @if (count($r['por_dia']))
            <div class="admin-table-wrap" style="max-height:420px;overflow-y:auto;">
                <table class="admin-table">
                    <thead><tr>
                        <th>Fecha</th><th style="text-align:right;">Pedidos</th><th style="text-align:right;">Unidades</th>
                        <th style="text-align:right;">Descuentos</th><th style="text-align:right;">Total</th>
                    </tr></thead>
                    <tbody>
                        @foreach (array_reverse($r['por_dia']) as $d)
                            <tr wire:key="dia-{{ $d['fecha'] }}">
                                <td class="cell-main">{{ $d['etiqueta'] }}</td>
                                <td style="text-align:right;">{{ $num($d['pedidos']) }}</td>
                                <td style="text-align:right;">{{ $num($d['unidades']) }}</td>
                                <td style="text-align:right;">{{ $clp($d['descuento']) }}</td>
                                <td style="text-align:right;" class="cell-main">{{ $clp($d['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr>
                        <td class="fw-bold">Total</td>
                        <td style="text-align:right;" class="fw-bold">{{ $num($t['pedidos']) }}</td>
                        <td style="text-align:right;" class="fw-bold">{{ $num($t['unidades']) }}</td>
                        <td style="text-align:right;" class="fw-bold">{{ $clp($t['descuento']) }}</td>
                        <td style="text-align:right;" class="fw-bold">{{ $clp($t['total']) }}</td>
                    </tr></tfoot>
                </table>
            </div>
        @else
            <p class="text-center py-5 mb-0" style="color:#849486;">Sin ventas en el período seleccionado.</p>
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

            const opcionesBarra = {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => clp(c.parsed.y) } } },
                scales: { y: { beginAtZero: true, ticks: { callback: v => clp(v) } } }
            };
            const opcionesTorta = {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => c.label + ': ' + clp(c.parsed) } } }
            };

            function render(d) {
                dibujar('chartDia', { type: 'bar', data: { labels: d.dias.labels, datasets: [{ data: d.dias.total, backgroundColor: '#004B26', borderRadius: 4 }] }, options: opcionesBarra });
                dibujar('chartMeses', { type: 'bar', data: { labels: d.meses.labels, datasets: [{ data: d.meses.total, backgroundColor: '#C9911B', borderRadius: 4 }] }, options: opcionesBarra });
                dibujar('chartMedios', { type: 'doughnut', data: { labels: d.medios.labels, datasets: [{ data: d.medios.total, backgroundColor: colores }] }, options: opcionesTorta });
                dibujar('chartCategorias', { type: 'doughnut', data: { labels: d.categorias.labels, datasets: [{ data: d.categorias.total, backgroundColor: colores }] }, options: opcionesTorta });
            }

            render(@json($this->graficos));

            function escuchar() {
                if (window.__reporteVentasOff) window.__reporteVentasOff();
                window.__reporteVentasOff = Livewire.on('reporte-graficos', (e) => render(e.datos ?? e[0]?.datos ?? e));
            }
            if (window.Livewire) escuchar(); else document.addEventListener('livewire:init', escuchar);
        })();
    </script>
@endpush
