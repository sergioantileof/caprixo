<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / <span>Dashboard</span></p>
            <h1>Dashboard</h1>
            <p>Resumen de ventas, pedidos y productos de Caprixo.</p>
        </div>
        <div class="d-flex gap-2">
            <span class="badge-estado badge-pagado" style="font-size:0.78rem;">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2.5" style="margin-right:2px;">
                    <circle cx="12" cy="12" r="10" />
                </svg>
                Datos actualizados en tiempo real
            </span>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-2">
            <input type="date" class="form-control" wire:model.live="fechaInicio" />
        </div>
    </div>

    <!-- KPIs -->
    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-2">
            <div class="kpi-card">
                <div class="kpi-top">
                    <div class="kpi-icon verde">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="12" y1="1" x2="12" y2="23" />
                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
                        </svg>
                    </div>
                    <span class="kpi-trend up" id="kpiVentasTrend">{{number_format($acumulado->cantidad, 0, ',', '.')}}</span>
                </div>
                <div class="kpi-value">${{number_format($acumulado->total, 0, ',', '.')}}</div>
                <div class="kpi-label">Ventas acumuladas</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="kpi-card">
                <div class="kpi-top">
                    <div class="kpi-icon verde">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="12" y1="1" x2="12" y2="23" />
                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
                        </svg>
                    </div>
                    <span class="kpi-trend up" id="kpiVentasTrend">{{number_format($ultimaSemana->cantidad, 0, ',', '.')}}</span>
                </div>
                <div class="kpi-value">${{number_format($ultimaSemana->total, 0, ',', '.')}}</div>
                <div class="kpi-label">Ventas últimos 7 días</div>
            </div>
        </div>        
        <div class="col-sm-6 col-xl-2">
            <div class="kpi-card">
                <div class="kpi-top">
                    <div class="kpi-icon dorado">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 2h6l1 4H8l1-4z" />
                            <path d="M4 6h16l-1.4 13.2A2 2 0 0 1 16.6 21H7.4a2 2 0 0 1-2-1.8L4 6z" />
                        </svg>
                    </div>
                    <span class="kpi-trend up" id="kpiPedidosTrend">+{{number_format($ventasHoy->cantidad, 0, ',', '.')}}</span>
                </div>
                <div class="kpi-value" id="kpiPedidosHoy">${{number_format($ventasHoy->total, 0, ',', '.')}}</div>
                <div class="kpi-label">
                    Pedidos de hoy
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="kpi-card">
                <div class="kpi-top">
                    <div class="kpi-icon oscuro">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="1" y="4" width="22" height="16" rx="2" />
                            <line x1="1" y1="10" x2="23" y2="10" />
                        </svg>
                    </div>
                </div>
                <div class="kpi-value">${{number_format($ultimosTreitaDias->promedio, 0, ',', '.')}}</div>
                <div class="kpi-label">Ticket promedio (30 días)</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="kpi-card">
                <div class="kpi-top">
                    <div class="kpi-icon rojo">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                    </div>
                    <span class="kpi-trend up">+0</span>
                </div>
                <div class="kpi-value">{{number_format($clientes->cantidad, 0, ',', '.')}}</div>
                <div class="kpi-label">Clientes</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="kpi-card">
                <button wire:click="generarReportePedidos" class="btn btn-sm btn-outline-success mt-1">Exportar Pedidos</button>
                <button wire:click="generarReporteProductos" class="btn btn-sm btn-outline-primary mt-1">Exportar Productos</button>                    
            </div>
        </div>        
    </div>

    <!-- Gráficos -->
    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="admin-panel">
                <div class="admin-panel-head">
                    <h2>Ventas últimos 14 días</h2>
                    <span class="small" style="color:#849486;">Pedidos pagados, en preparación, despacho o entregados</span>
                </div>
                <canvas id="chartVentas" height="110"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="admin-panel">
                <div class="admin-panel-head">
                    <h2>Ventas por categoría</h2>
                </div>
                <canvas id="chartCategorias" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Tablas -->
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="admin-panel">
                <div class="admin-panel-head">
                    <h2>Pedidos recientes</h2>
                    <a href="pedidos.html" class="small fw-bold text-decoration-none" style="color:var(--verde);">Ver
                        todos &rarr;</a>
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>N° orden</th>
                                <th>Cliente</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody id="tablaPedidosRecientes">
                            @foreach($pedidos as $pedido)
                                <tr>
                                    <td class="cell-main">{{$pedido->id}}</td>
                                    <td>
                                        @empty(!$pedido->cliente)
                                            {{ucwords($pedido->cliente->name)}} {{ucwords($pedido->cliente->lastname)}}
                                        @endempty
                                    </td>
                                    <td class="cell-sub">{{$pedido->created_at}}</td>
                                    <td><span class="badge-estado">{{ucwords($pedido->estado->titulo)}}</span></td>
                                    <td class="cell-main">${{number_format($pedido->total, 0, ',', '.')}}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="admin-panel">
                <div class="admin-panel-head">
                    <h2>Productos más vendidos</h2>
                    <a href="productos.html" class="small fw-bold text-decoration-none"
                        style="color:var(--verde);">Ver catálogo &rarr;</a>
                </div>
                <div id="listaTopProductos" class="d-flex flex-column gap-3">
                    @foreach($productos as $producto)
                        <div class="d-flex align-items-center gap-3">
                            <span class="fw-bold" style="color:var(--dorado); width:18px;">{{$producto->subproducto->id}}</span>
                            <img src="{{$producto->subproducto->imagen}}" alt="{{ucwords($producto->subproducto->subtitulo)}}" style="width:44px;height:44px;border-radius:8px;object-fit:cover;flex:none;">
                            <div class="flex-grow-1">
                                <div class="small fw-bold" style="color:var(--verde-oscuro);">
                                    {{ucwords($producto->subproducto->producto->titulo)}} {{ucwords($producto->subproducto->subtitulo)}}
                                </div>
                                <div class="small" style="color:#849486;">
                                    {{number_format($producto->cantidad, 0, ',', '.')}} unidades vendidas
                                </div>
                            </div>
                            <div class="fw-bold text-rojo small">
                                ${{number_format($producto->total, 0, ',', '.')}}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@push('js')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        (function() {
            // Gráfico de ventas (14 días)
            const datos = @json($ventasPorFecha);
            const dias = datos.fecha;
            const valores = datos.total;
            new Chart(document.getElementById('chartVentas'), {
                type: 'bar',
                data: {
                    labels: dias,
                    datasets: [{
                        label: 'Ventas',
                        data: valores,
                        backgroundColor: '#004B26',
                        borderRadius: 6,
                        maxBarThickness: 28
                    }]
                },
                options: {
                    plugins: {
                        legend: {
                            display: false
                        },
                        datalabels: {
                            color: '#000', // Color del texto del valor
                            anchor: 'end', // Posición respecto a la barra ('end', 'center', 'start')
                            align: 'top',  // Alineación del texto ('top', 'bottom', 'center')
                            font: {
                                weight: 'bold'
                            }
                        }
                    },
                    scales: {
                        y: {
                            ticks: {
                                callback: function(v) {
                                    return '$' + v;
                                },
                                color: '#849486'
                            },
                            grid: {
                                color: '#f1ece0'
                            }
                        },
                        x: {
                            ticks: {
                                color: '#849486'
                            },
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });

            // Gráfico de categorías
            const categorias = @json($acumuladoMedioPago);
            new Chart(document.getElementById('chartCategorias'), {
                type: 'doughnut',
                data: {
                    labels: Object.keys(categorias),
                    datasets: [{
                        data: Object.values(categorias),
                        backgroundColor: ['#004B26', '#C9911B', '#BE0814', '#00311C'],
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 10,
                                font: {
                                    size: 11
                                },
                                color: '#4a5a4f'
                            }
                        }
                    }
                }
            });
        })();
    </script>
@endpush
