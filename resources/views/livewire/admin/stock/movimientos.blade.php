@php
    $movs = $this->movimientos;
    $mostrar = array_slice($movs, 0, $limite);
    $cant = fn ($n) => rtrim(rtrim(number_format($n, 3, ',', '.'), '0'), ',');
    $entradas = array_sum(array_map(fn ($m) => $m['cantidad'] > 0 && $m['motivo'] !== 'ajuste_inicial' ? 1 : 0, $movs));
    $salidas = array_sum(array_map(fn ($m) => $m['cantidad'] < 0 ? 1 : 0, $movs));
    $origenes = ['compra' => 'Compras', 'venta' => 'Ventas', 'receta' => 'Consumo por receta', 'manual' => 'Manuales (stock)'];
@endphp
<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Stock / <span>Movimientos</span></p>
            <h1>Movimientos de stock</h1>
            <p>Todas las entradas y salidas: compras (compras_productos), ventas (pedido_productos), consumo por receta y registros manuales.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge-estado badge-pagado" style="font-size:0.78rem;">{{ $this->fechas[0]->format('d-m-Y') }} → {{ $this->fechas[1]->format('d-m-Y') }}</span>
            <button type="button" class="btn-caprixo" wire:click="exportar" wire:loading.attr="disabled" wire:target="exportar">
                <span wire:loading.remove wire:target="exportar">Exportar a Excel</span><span wire:loading wire:target="exportar">Generando...</span>
            </button>
        </div>
    </div>
    @include('partials.stock-menu')

    <div class="admin-panel p-3 mb-3">
        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach (['hoy' => 'Hoy', 'semana' => '7 días', 'treinta' => '30 días', 'mes' => 'Mes en curso', 'mesAnterior' => 'Mes anterior', 'anio' => 'Año en curso'] as $clave => $etiqueta)
                <button type="button" class="{{ $rangoActivo === $clave ? 'btn-caprixo' : 'btn-outline-verde' }} px-3" wire:click="rango('{{ $clave }}')">{{ $etiqueta }}</button>
            @endforeach
        </div>
        <div class="row g-2">
            <div class="col-6 col-lg-2"><label class="form-label small mb-1" for="mv_d">Desde</label><input type="date" class="form-control" id="mv_d" wire:model.live="fechaDesde"></div>
            <div class="col-6 col-lg-2"><label class="form-label small mb-1" for="mv_h">Hasta</label><input type="date" class="form-control" id="mv_h" wire:model.live="fechaHasta"></div>
            <div class="col-6 col-lg-2">
                <label class="form-label small mb-1" for="mv_t">Tipo</label>
                <select class="form-select" id="mv_t" wire:model.live="tipo"><option value="">Todos</option><option value="entrada">Entradas</option><option value="salida">Salidas</option><option value="ajuste">Ajustes / conteos</option></select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small mb-1" for="mv_o">Origen</label>
                <select class="form-select" id="mv_o" wire:model.live="origen"><option value="">Todos</option>@foreach ($origenes as $k => $e)<option value="{{ $k }}">{{ $e }}</option>@endforeach</select>
            </div>
            <div class="col-12 col-lg-4"><label class="form-label small mb-1" for="mv_q">Buscar ítem</label><input type="search" class="form-control" id="mv_q" wire:model.live.debounce.400ms="busqueda" placeholder="Nombre..."></div>
        </div>
    </div>

    <div class="admin-panel">
        <div class="admin-panel-head"><h2>{{ number_format(count($movs), 0, ',', '.') }} movimientos <span class="small" style="color:#849486;">({{ $entradas }} entradas · {{ $salidas }} salidas)</span></h2></div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Fecha</th><th>Ítem</th><th>Origen</th><th>Motivo</th><th>Documento / detalle</th><th style="text-align:right;">Entrada</th><th style="text-align:right;">Salida</th></tr></thead>
                <tbody>
                    @forelse ($mostrar as $m)
                        <tr wire:key="mov-{{ $m['clave'] }}-{{ $m['id'] }}">
                            <td>{{ \Illuminate\Support\Carbon::parse($m['fecha'])->format('d-m-Y H:i') }}</td>
                            <td class="cell-main">{{ $m['nombre'] }}</td>
                            <td>{{ $origenes[$m['origen']] ?? $m['origen'] }}</td>
                            <td>{{ \App\Services\StockCalculator::MOTIVOS[$m['motivo']] ?? $m['motivo'] }}</td>
                            <td>{{ $m['documento'] }} @if ($m['detalle']) <span class="cell-sub">{{ $m['detalle'] }}</span> @endif</td>
                            <td style="text-align:right;color:#1a5c34;">{{ $m['cantidad'] > 0 ? $cant($m['cantidad']) . ' ' . $m['unidad'] : '' }}</td>
                            <td style="text-align:right;color:#8f1f1f;">{{ $m['cantidad'] < 0 ? $cant(-$m['cantidad']) . ' ' . $m['unidad'] : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4" style="color:#849486;">No hay movimientos en este rango.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if (count($movs) > $limite)
            <div class="text-center p-3"><button type="button" class="btn-outline-verde px-4" wire:click="masFilas">Mostrar más ({{ count($movs) - $limite }} restantes)</button></div>
        @endif
    </div>
</div>
