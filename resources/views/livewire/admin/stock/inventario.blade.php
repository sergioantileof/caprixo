@php
    $num = fn ($n) => number_format($n, 3, ',', '.');
    $clp = fn ($n) => '$' . number_format($n, 0, ',', '.');
    $cant = fn ($n) => rtrim(rtrim(number_format($n, 3, ',', '.'), '0'), ',');
    $filas = $this->filas;
    $badge = ['ok' => 'badge-activo', 'bajo' => 'badge-pendiente', 'sin_stock' => 'badge-inactivo', 'sin_conteo' => 'badge-inactivo'];
    $tipos = \App\Services\StockCalculator::CATEGORIAS_ITEM;
    $kardex = $this->kardex;
@endphp
<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Stock / <span>Inventario</span></p>
            <h1>Inventario</h1>
            <p>Stock de materias primas, bebidas y productos finales: entradas por compras, salidas por ventas y recetas.</p>
        </div>
        <button type="button" class="btn-caprixo" wire:click="exportar" wire:loading.attr="disabled" wire:target="exportar">
            <span wire:loading.remove wire:target="exportar">Exportar a Excel</span><span wire:loading wire:target="exportar">Generando...</span>
        </button>
    </div>
    @include('partials.stock-menu')

    <div class="admin-panel">
        <div class="admin-toolbar">
            <div class="admin-toolbar-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8" /><line x1="21" y1="21" x2="16.65" y2="16.65" /></svg>
                <input type="search" class="form-control" wire:model.live.debounce.300ms="busqueda" placeholder="Buscar ítem...">
            </div>
            <select class="form-select" style="max-width:220px;" aria-label="Tipo" wire:model.live="tipo">
                <option value="">Todas las categorías</option>
                @foreach ($tipos as $k => $e)<option value="{{ $k }}">{{ $e }}</option>@endforeach
            </select>
            <select class="form-select" style="max-width:200px;" aria-label="Estado" wire:model.live="estado">
                <option value="">Todos los estados</option>
                @foreach (\App\Services\StockCalculator::ESTADOS as $k => $e)<option value="{{ $k }}">{{ $e }}</option>@endforeach
            </select>
            <span class="small ms-auto" style="color:#849486;">{{ $filas->count() }} ítems · valor {{ $clp($filas->sum('valor')) }}</span>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr>
                    <th>Ítem</th><th>Categoría</th>
                    <th style="text-align:right;">Stock</th><th style="text-align:right;">Mínimo</th>
                    <th>Estado</th>
                    <th style="text-align:right;">Costo unit. neto</th><th style="text-align:right;">Valor</th>
                    <th style="text-align:right;">Acciones</th>
                </tr></thead>
                <tbody>
                    @forelse ($filas as $r)
                        <tr wire:key="inv-{{ $r['clave'] }}">
                            <td>
                                <div class="cell-main">{{ $r['nombre'] }}</div>
                                <div class="cell-sub">{{ $r['detalle'] }}</div>
                            </td>
                            <td>{{ $tipos[$r['categoria']] ?? $r['categoria'] }}</td>
                            <td style="text-align:right;" class="cell-main">
                                @if ($r['stock'] === null) — @else <span style="{{ $r['stock'] <= 0 ? 'color:#8f1f1f;' : '' }}">{{ $cant($r['stock']) }}</span> <span class="cell-sub">{{ $r['unidad'] }}</span> @endif
                            </td>
                            <td style="text-align:right;">{{ $r['minimo'] > 0 ? $cant($r['minimo']) : '—' }}</td>
                            <td><span class="badge-estado {{ $badge[$r['estado']] }}">{{ \App\Services\StockCalculator::ESTADOS[$r['estado']] }}</span></td>
                            <td style="text-align:right;">{{ $r['costo'] > 0 ? '$' . number_format($r['costo'], $r['costo'] < 100 ? 2 : 0, ',', '.') : '—' }}</td>
                            <td style="text-align:right;" class="cell-main">{{ $r['valor'] > 0 ? $clp($r['valor']) : '—' }}</td>
                            <td>
                                <div class="d-flex gap-1 justify-content-end flex-wrap">
                                    <button type="button" class="btn-outline-verde px-2" title="Entrada" wire:click="nuevoMovimiento('{{ $r['clave'] }}', 'entrada')">+ Entrada</button>
                                    <button type="button" class="btn-outline-verde px-2" title="Salida" wire:click="nuevoMovimiento('{{ $r['clave'] }}', 'salida')">− Salida</button>
                                    <button type="button" class="btn-outline-verde px-2" title="Conteo físico" wire:click="nuevoMovimiento('{{ $r['clave'] }}', 'conteo')">Conteo</button>
                                    <button type="button" class="btn-outline-verde px-2" title="Kardex" wire:click="verKardex('{{ $r['clave'] }}')">Kardex</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-4" style="color:#849486;">No hay ítems con esos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ===== MODAL: ENTRADA / SALIDA / CONTEO ===== --}}
    <div wire:ignore.self class="modal fade admin-modal" id="modalMovimiento" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">
                        {{ ['entrada' => 'Registrar entrada', 'salida' => 'Registrar salida', 'conteo' => 'Conteo físico'][$form->tipo] ?? 'Movimiento' }}
                        @if (isset($this->todos[$form->clave])) — {{ $this->todos[$form->clave]['nombre'] }} @endif
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    @php $itemForm = $this->todos[$form->clave] ?? null; @endphp
                    <form wire:submit.prevent="guardarMovimiento">
                        <div class="row g-3">
                            @if ($itemForm)
                                <div class="col-12 small" style="color:#5f7a66;">
                                    Stock actual: <strong>{{ $itemForm['stock'] === null ? 'sin conteo inicial' : $cant($itemForm['stock']) . ' ' . $itemForm['unidad'] }}</strong>
                                    @if ($form->tipo === 'conteo')
                                        · @if ($itemForm['inicializado']) Se registrará un ajuste por la diferencia con lo que cuentes. @else Será el conteo inicial: desde aquí se calcula el stock. @endif
                                    @endif
                                </div>
                            @endif

                            @if ($form->tipo !== 'conteo')
                                <div class="col-md-6">
                                    <label class="form-label" for="mv_motivo">Motivo *</label>
                                    <select class="form-select @error('form.motivo') is-invalid @enderror" id="mv_motivo" wire:model="form.motivo">
                                        @foreach ($motivos[$form->tipo] ?? [] as $m)
                                            <option value="{{ $m }}">{{ \App\Services\StockCalculator::MOTIVOS[$m] }}</option>
                                        @endforeach
                                    </select>
                                    @error('form.motivo') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            @endif
                            <div class="col-md-{{ $form->tipo === 'conteo' ? '12' : '6' }}">
                                <label class="form-label" for="mv_cantidad">{{ $form->tipo === 'conteo' ? 'Cantidad contada' : 'Cantidad' }} @if ($itemForm)({{ $itemForm['unidad'] }})@endif *</label>
                                <input type="number" step="0.001" min="0" class="form-control @error('form.cantidad') is-invalid @enderror" id="mv_cantidad" wire:model="form.cantidad">
                                @error('form.cantidad') <span class="text-danger">{{ $message }}</span> @enderror
                            </div>

                            @if ($form->tipo === 'entrada')
                                <div class="col-md-4">
                                    <label class="form-label" for="mv_costo">Costo unitario neto (CLP)</label>
                                    <input type="number" step="0.01" min="0" class="form-control @error('form.costo_unitario') is-invalid @enderror" id="mv_costo" wire:model="form.costo_unitario" placeholder="opcional">
                                    @error('form.costo_unitario') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="mv_documento">Documento</label>
                                    <input type="text" class="form-control @error('form.documento') is-invalid @enderror" id="mv_documento" wire:model="form.documento" placeholder="Factura / boleta">
                                    @error('form.documento') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="mv_proveedor">Proveedor</label>
                                    <select class="form-select" id="mv_proveedor" wire:model="form.proveedor_id">
                                        <option value="">Sin proveedor</option>
                                        @foreach ($proveedores as $p)<option value="{{ $p->id }}">{{ ucwords($p->titulo) }}</option>@endforeach
                                    </select>
                                </div>
                            @endif

                            @if ($form->tipo !== 'conteo')
                                <div class="col-md-6">
                                    <label class="form-label" for="mv_fecha">Fecha y hora *</label>
                                    <input type="datetime-local" class="form-control @error('form.fecha') is-invalid @enderror" id="mv_fecha" wire:model="form.fecha">
                                    @error('form.fecha') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            @endif
                            <div class="col-md-{{ $form->tipo === 'conteo' ? '12' : '6' }}">
                                <label class="form-label" for="mv_nota">Nota</label>
                                <input type="text" class="form-control @error('form.nota') is-invalid @enderror" id="mv_nota" wire:model="form.nota" maxlength="255">
                                @error('form.nota') <span class="text-danger">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-caprixo px-4" wire:loading.attr="disabled" wire:target="guardarMovimiento">Guardar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== MODAL: KARDEX ===== --}}
    <div wire:ignore.self class="modal fade admin-modal" id="modalKardex" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">Kardex @if ($kardex) — {{ $kardex['item']['nombre'] }} ({{ $kardex['item']['unidad'] }}) @endif</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    @if ($kardex)
                        <p class="small" style="color:#5f7a66;">
                            @if ($kardex['inicializado'])
                                Conteo inicial: {{ \Illuminate\Support\Carbon::parse($kardex['fecha_conteo'])->format('d-m-Y H:i') }} · Stock actual <strong>{{ $cant($kardex['stock']) }} {{ $kardex['item']['unidad'] }}</strong>.
                                Los movimientos anteriores al conteo se muestran en gris y no suman.
                            @else
                                Este ítem no tiene conteo inicial; registra un "Conteo" para empezar a controlar su stock.
                            @endif
                            @if (count($kardex['kardex']) >= 200) Mostrando los últimos 200 movimientos. @endif
                        </p>
                        <div class="admin-table-wrap">
                            <table class="admin-table">
                                <thead><tr><th>Fecha</th><th>Motivo</th><th>Documento / detalle</th><th style="text-align:right;">Entrada</th><th style="text-align:right;">Salida</th><th style="text-align:right;">Saldo</th></tr></thead>
                                <tbody>
                                    @forelse ($kardex['kardex'] as $k)
                                        <tr style="{{ $k['anterior'] ? 'opacity:.5;' : '' }}">
                                            <td>{{ \Illuminate\Support\Carbon::parse($k['fecha'])->format('d-m-Y H:i') }}</td>
                                            <td>{{ \App\Services\StockCalculator::MOTIVOS[$k['motivo']] ?? $k['motivo'] }}</td>
                                            <td>{{ $k['documento'] }} @if ($k['detalle']) <span class="cell-sub">{{ $k['detalle'] }}</span> @endif</td>
                                            <td style="text-align:right;">{{ $k['entrada'] > 0 ? $cant($k['entrada']) : '' }}</td>
                                            <td style="text-align:right;">{{ $k['salida'] > 0 ? $cant($k['salida']) : '' }}</td>
                                            <td style="text-align:right;" class="cell-main">{{ $k['saldo'] === null ? '—' : $cant($k['saldo']) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center py-3" style="color:#849486;">Sin movimientos.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
