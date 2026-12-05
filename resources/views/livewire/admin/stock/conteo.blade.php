@php
    $filas = $this->filas;
    $cant = fn ($n) => rtrim(rtrim(number_format($n, 3, ',', '.'), '0'), ',');
    $tipos = \App\Services\StockCalculator::CATEGORIAS_ITEM;
@endphp
<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Stock / <span>Conteo físico</span></p>
            <h1>Conteo físico</h1>
            <p>Ingresa lo que hay realmente. El primer conteo de cada ítem es su <strong>conteo inicial</strong> (desde ahí se calcula el stock); los siguientes registran un ajuste por la diferencia.</p>
        </div>
        <button type="button" class="btn-caprixo" wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar">
            <span wire:loading.remove wire:target="guardar">Guardar conteo</span><span wire:loading wire:target="guardar">Guardando...</span>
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
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="solo_sin" wire:model.live="soloSinConteo">
                <label class="form-check-label small" for="solo_sin">Solo sin conteo inicial</label>
            </div>
            <span class="small ms-auto" style="color:#849486;">{{ $filas->count() }} ítems</span>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Ítem</th><th>Categoría</th><th style="text-align:right;">Stock calculado</th><th style="width:210px;">Cantidad contada</th></tr></thead>
                <tbody>
                    @forelse ($filas as $r)
                        <tr wire:key="cnt-{{ $r['clave'] }}">
                            <td><div class="cell-main">{{ $r['nombre'] }}</div><div class="cell-sub">{{ $r['detalle'] }}</div></td>
                            <td>{{ $tipos[$r['categoria']] ?? $r['categoria'] }}</td>
                            <td style="text-align:right;">
                                @if ($r['stock'] === null) <span class="badge-estado badge-inactivo">Sin conteo inicial</span>
                                @else {{ $cant($r['stock']) }} <span class="cell-sub">{{ $r['unidad'] }}</span> @endif
                            </td>
                            <td>
                                <div class="input-group">
                                    <input type="number" step="0.001" min="0" class="form-control @error('conteos.' . $r['clave']) is-invalid @enderror" wire:model="conteos.{{ $r['clave'] }}" placeholder="{{ $r['unidad'] }}">
                                    <span class="input-group-text">{{ $r['unidad'] }}</span>
                                </div>
                                @error('conteos.' . $r['clave']) <span class="text-danger small">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-4" style="color:#849486;">No hay ítems con esos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
