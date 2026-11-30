@php
    $r = $this->reporte;
    $t = $r['totales'];
    $clp = fn ($n) => '$' . number_format($n, 0, ',', '.');
    $num = fn ($n) => number_format($n, 0, ',', '.');
    $pct = fn ($n) => number_format($n, 1, ',', '.') . '%';
    // Precio unitario: sin decimales si es entero, con 2 si no
    $unit = fn ($n) => $n === null ? '—' : '$' . number_format($n, fmod($n, 1) == 0 ? 0 : 2, ',', '.');
    $costo = fn ($n) => $n === null ? '—' : '$' . number_format($n, fmod($n, 1) == 0 ? 0 : 2, ',', '.');
@endphp
<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / <span>Subproductos por proveedor</span></p>
            <h1>Subproductos por proveedor</h1>
            <p>Cantidad vendida y monto total vendido de cada subproducto, filtrado por proveedor y fechas.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge-estado badge-pagado" style="font-size:0.78rem;" wire:loading.class="badge-pendiente">
                <span wire:loading.remove wire:target="rango,fechaDesde,fechaHasta,proveedor,estado,busqueda,orden,sinVentas,limpiar">{{ $this->fechas[0]->format('d-m-Y') }} → {{ $this->fechas[1]->format('d-m-Y') }}</span>
                <span wire:loading wire:target="rango,fechaDesde,fechaHasta,proveedor,estado,busqueda,orden,sinVentas,limpiar">Actualizando...</span>
            </span>
            <button type="button" class="btn-caprixo" wire:click="exportarExcel" wire:loading.attr="disabled" wire:target="exportarExcel">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px;margin-right:4px;">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                    <polyline points="7 10 12 15 17 10" />
                    <line x1="12" y1="15" x2="12" y2="3" />
                </svg>
                <span wire:loading.remove wire:target="exportarExcel">Exportar a Excel</span>
                <span wire:loading wire:target="exportarExcel">Generando...</span>
            </button>
        </div>
    </div>

    {{-- ===== FILTROS ===== --}}
    <div class="admin-panel p-3 mb-3">
        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach (['hoy' => 'Hoy', 'semana' => '7 días', 'treinta' => '30 días', 'mes' => 'Mes en curso', 'mesAnterior' => 'Mes anterior', 'anio' => 'Año en curso', 'anioAnterior' => 'Año anterior'] as $clave => $etiqueta)
                <button type="button" class="{{ $rangoActivo === $clave ? 'btn-caprixo' : 'btn-outline-verde' }} px-3" wire:click="rango('{{ $clave }}')">{{ $etiqueta }}</button>
            @endforeach
        </div>
        <div class="row g-2">
            <div class="col-6 col-lg-2">
                <label class="form-label small mb-1" for="sp_desde">Desde</label>
                <input type="date" class="form-control" id="sp_desde" wire:model.live="fechaDesde">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small mb-1" for="sp_hasta">Hasta</label>
                <input type="date" class="form-control" id="sp_hasta" wire:model.live="fechaHasta">
            </div>
            <div class="col-12 col-lg-4">
                <label class="form-label small mb-1" for="sp_proveedor">Proveedor</label>
                <select class="form-select" id="sp_proveedor" wire:model.live="proveedor">
                    <option value="">Todos los proveedores</option>
                    <option value="sin">Sin proveedor</option>
                    @foreach ($proveedores as $p)
                        <option value="{{ $p->id }}">{{ ucwords($p->titulo) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-4">
                <label class="form-label small mb-1" for="sp_estado">Estado del pedido</label>
                <select class="form-select" id="sp_estado" wire:model.live="estado">
                    @foreach (\App\Services\ReporteSubproductosService::ESTADOS as $clave => $e)
                        <option value="{{ $clave }}">{{ $e['etiqueta'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-4">
                <label class="form-label small mb-1" for="sp_busqueda">Buscar</label>
                <input type="search" class="form-control" id="sp_busqueda" wire:model.live.debounce.400ms="busqueda" placeholder="Subproducto, producto o código de barra...">
            </div>
            <div class="col-6 col-lg-3">
                <label class="form-label small mb-1" for="sp_orden">Ordenar por</label>
                <select class="form-select" id="sp_orden" wire:model.live="orden">
                    @foreach (\App\Services\ReporteSubproductosService::ORDENES as $clave => $etiqueta)
                        <option value="{{ $clave }}">{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-3 d-flex align-items-end gap-3">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="sp_sin_ventas" wire:model.live="sinVentas">
                    <label class="form-check-label small" for="sp_sin_ventas">Incluir sin ventas</label>
                </div>
            </div>
            <div class="col-12 col-lg-2 d-flex align-items-end justify-content-lg-end">
                <button type="button" class="btn-outline-verde px-3 mb-1" wire:click="limpiar">Limpiar filtros</button>
            </div>
        </div>
    </div>

    {{-- ===== KPIs ===== --}}
    <div class="row g-3 mb-3">
        @foreach ([
            ['Monto total vendido', $clp($t['monto']), 'en el período', 'verde'],
            ['Costo de compra neto', $costo($t['costo']), $t['sin_precio_compra'] > 0 ? $num($t['sin_precio_compra']) . ' sin precio de compra' : 'precio compra neto × cantidad', 'rojo'],
            ['Cantidad vendida', $num($t['cantidad']), 'unidades', 'dorado'],
            ['Subproductos', $num($t['subproductos']), $num($t['con_ventas']) . ' con ventas', 'verde'],
        ] as [$etiqueta, $valor, $nota, $color])
            <div class="col-sm-6 col-xl-3">
                <div class="kpi-card">
                    <div class="kpi-top">
                        <div class="kpi-icon {{ $color }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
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

    {{-- ===== RESUMEN POR PROVEEDOR ===== --}}
    @if ($r['proveedores']->count() > 1)
        <div class="admin-panel mb-3">
            <div class="admin-panel-head"><h2>Resumen por proveedor</h2></div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr>
                        <th>Proveedor</th>
                        <th style="text-align:right;">Subproductos</th>
                        <th style="text-align:right;">Cantidad vendida</th>
                        <th style="text-align:right;">Monto vendido</th>
                        <th style="text-align:right;">Costo compra neto</th>
                        <th style="text-align:right;">% del monto</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($r['proveedores'] as $p)
                            <tr>
                                <td class="cell-main">{{ $p['proveedor'] }}</td>
                                <td style="text-align:right;">{{ $num($p['subproductos']) }}</td>
                                <td style="text-align:right;">{{ $num($p['cantidad']) }}</td>
                                <td style="text-align:right;" class="cell-main">{{ $clp($p['monto']) }}</td>
                                <td style="text-align:right;">{{ $costo($p['costo']) }}</td>
                                <td style="text-align:right;">{{ $pct($p['porcentaje']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- ===== TABLA DE SUBPRODUCTOS ===== --}}
    <div class="admin-panel">
        <div class="admin-panel-head"><h2>Subproductos</h2></div>
        @if ($r['filas']->count())
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr>
                        <th>Subproducto</th>
                        <th>Proveedor</th>
                        <th>Categoría / Subcategoría</th>
                        <th>Código barra</th>
                        <th style="text-align:right;">Precio</th>
                        <th style="text-align:right;">Precio compra neto</th>
                        <th style="text-align:right;">Cantidad vendida</th>
                        <th style="text-align:right;">Monto total vendido</th>
                        <th style="text-align:right;">Costo compra neto total</th>
                        <th style="text-align:right;">% del monto</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($r['filas'] as $f)
                            <tr wire:key="sp-{{ $f['id'] }}">
                                <td>
                                    <div class="cell-main">{{ $f['nombre'] }}</div>
                                    <div class="cell-sub">#{{ $f['id'] }}@unless ($f['activo']) · inactivo @endunless</div>
                                </td>
                                <td>{{ $f['proveedor'] }}</td>
                                <td>{{ $f['categoria'] }} / {{ $f['subcategoria'] }}</td>
                                <td>{{ $f['codigo_barra'] }}</td>
                                <td style="text-align:right;">{{ $clp($f['precio']) }}</td>
                                <td style="text-align:right;">{{ $unit($f['precio_compra_neto']) }}</td>
                                <td style="text-align:right;" class="cell-main">{{ $num($f['cantidad']) }}</td>
                                <td style="text-align:right;" class="cell-main">{{ $clp($f['monto']) }}</td>
                                <td style="text-align:right;" class="cell-main">{{ $costo($f['costo_total']) }}</td>
                                <td style="text-align:right;">{{ $pct($f['porcentaje']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td class="cell-main" colspan="5">Total</td>
                            <td></td>
                            <td style="text-align:right;" class="cell-main">{{ $num($t['cantidad']) }}</td>
                            <td style="text-align:right;" class="cell-main">{{ $clp($t['monto']) }}</td>
                            <td style="text-align:right;" class="cell-main">{{ $costo($t['costo']) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @else
            <div class="text-center py-5">
                <p class="fw-bold mb-1" style="color:var(--verde-oscuro);">No hay subproductos con esos filtros</p>
                <p class="small mb-0" style="color:#849486;">Prueba con otro proveedor o amplía el tramo de fechas.</p>
            </div>
        @endif
    </div>
</div>
