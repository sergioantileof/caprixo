@php $tipos = \App\Services\StockCalculator::TIPOS_ITEM; @endphp
<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Stock / <span>Configuración</span></p>
            <h1>Configuración de stock</h1>
            <p>Define qué materias primas son de reventa (bebidas), el stock mínimo de cada ítem y qué receta se descuenta al vender cada producto.</p>
        </div>
    </div>
    @include('partials.stock-menu')

    {{-- ===== ÍTEMS ===== --}}
    <div class="admin-panel mb-3">
        <div class="admin-toolbar">
            <div class="admin-toolbar-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8" /><line x1="21" y1="21" x2="16.65" y2="16.65" /></svg>
                <input type="search" class="form-control" wire:model.live.debounce.300ms="busqueda" placeholder="Buscar ítem...">
            </div>
            <span class="small" style="color:#849486;">
                <strong>Materia prima</strong>: insumo de recetas · <strong>Reventa</strong>: se compra y se vende igual (bebidas); se vincula a su subproducto.
            </span>
            <button type="button" class="btn-caprixo ms-auto" wire:click="guardarItems" wire:loading.attr="disabled" wire:target="guardarItems">
                <span wire:loading.remove wire:target="guardarItems">Guardar ítems</span><span wire:loading wire:target="guardarItems">Guardando...</span>
            </button>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Ítem</th><th style="width:200px;">Tipo</th><th style="width:300px;">Subproducto vinculado (reventa)</th><th style="width:170px;">Stock mínimo</th></tr></thead>
                <tbody>
                    @foreach ($items as $clave => $r)
                        <tr wire:key="cfg-{{ $clave }}">
                            <td><div class="cell-main">{{ $r['nombre'] }}</div><div class="cell-sub">{{ $r['detalle'] }}</div></td>
                            <td>
                                @if ($r['tipo'] === 'producto')
                                    {{ $tipos['producto'] }}
                                @else
                                    <select class="form-select" wire:model.live="cfg.{{ $clave }}.tipo" aria-label="Tipo de {{ $r['nombre'] }}">
                                        <option value="insumo">{{ $tipos['insumo'] }}</option>
                                        <option value="reventa">{{ $tipos['reventa'] }}</option>
                                    </select>
                                @endif
                            </td>
                            <td>
                                @if (($cfg[$clave]['tipo'] ?? '') === 'reventa')
                                    <select class="form-select" wire:model="cfg.{{ $clave }}.subproducto_id" aria-label="Subproducto de {{ $r['nombre'] }}">
                                        <option value="">Elegir subproducto...</option>
                                        @foreach ($subproductos as $s)<option value="{{ $s['id'] }}">{{ $s['nombre'] }}</option>@endforeach
                                    </select>
                                @else <span class="cell-sub">—</span> @endif
                            </td>
                            <td>
                                <div class="input-group">
                                    <input type="number" step="0.001" min="0" class="form-control @error('cfg.' . $clave . '.minimo') is-invalid @enderror" wire:model="cfg.{{ $clave }}.minimo" aria-label="Stock mínimo de {{ $r['nombre'] }}">
                                    <span class="input-group-text">{{ $r['unidad'] }}</span>
                                </div>
                                @error('cfg.' . $clave . '.minimo') <span class="text-danger small">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- ===== RECETAS ===== --}}
    <div class="admin-panel">
        <div class="admin-panel-head d-flex justify-content-between align-items-center">
            <h2>Recetas que descuentan ingredientes al vender</h2>
            @if ($recetas->count())
                <button type="button" class="btn-caprixo" wire:click="guardarRecetas" wire:loading.attr="disabled" wire:target="guardarRecetas">Guardar recetas</button>
            @endif
        </div>
        <p class="small px-3 mb-2" style="color:#5f7a66;">
            Al vincular una receta con un producto, cada unidad vendida descuenta <em>cantidad ÷ rendimiento</em> de cada ingrediente (con la conversión g → kg).
            Los productos sin receta vinculada no descuentan ingredientes.
        </p>
        @if ($recetas->count())
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Receta</th><th>Rendimiento</th><th style="width:360px;">Producto que se vende</th></tr></thead>
                    <tbody>
                        @foreach ($recetas as $rc)
                            <tr wire:key="rec-{{ $rc->id }}">
                                <td class="cell-main">{{ $rc->titulo }}</td>
                                <td>{{ $rc->rendimiento }} {{ $rc->unidad_rendimiento }}</td>
                                <td>
                                    <select class="form-select" wire:model="vinculos.{{ $rc->id }}" aria-label="Producto de {{ $rc->titulo }}">
                                        <option value="">Sin vincular</option>
                                        @foreach ($subproductos as $s)<option value="{{ $s['id'] }}">{{ $s['nombre'] }}</option>@endforeach
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="px-3 pb-3 mb-0" style="color:#849486;">No hay recetas (o el módulo de recetas aún no está instalado).</p>
        @endif
    </div>
</div>
