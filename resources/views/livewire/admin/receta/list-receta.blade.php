@php
    $clp = fn ($n) => '$' . number_format($n, 0, ',', '.');
    // Muestra centavos solo cuando el valor no es entero ($0,80 · $4,21 · $1.250)
    $clpd = fn ($n, $max = 2) => '$' . (abs($n - round($n)) < 0.5 * 10 ** -$max ? number_format($n, 0, ',', '.') : preg_replace('/(,\d{2}\d*?)0+$/', '$1', number_format($n, $max, ',', '.')));
@endphp
<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / <span>Recetas</span></p>
            <h1>Recetas</h1>
            <p>Recetas de pastelería, empanadas y panes con su costo y precio de venta.</p>
        </div>
        <a href="{{ route('recetas.crear') }}" class="btn-caprixo text-decoration-none">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" style="vertical-align:-3px;margin-right:4px;">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            Nueva receta
        </a>
    </div>

    <div class="admin-panel">
        <div class="admin-toolbar">
            <div class="admin-toolbar-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="search" class="form-control" wire:model.live.debounce.300ms="busqueda" placeholder="Buscar receta...">
            </div>
            <select class="form-select" data-buscar style="max-width:170px;" aria-label="Categoría" wire:model.live="categoria">
                <option value="">Todas las categorías</option>
                @foreach (\App\Models\Receta::CATEGORIAS as $valor => $etiqueta)
                    <option value="{{ $valor }}">{{ $etiqueta }}</option>
                @endforeach
            </select>
            <select class="form-select" style="max-width:150px;" aria-label="Estado" wire:model.live="estado">
                <option value="">Todos los estados</option>
                @foreach (\App\Models\Receta::ESTADOS as $valor => $etiqueta)
                    <option value="{{ $valor }}">{{ $etiqueta }}</option>
                @endforeach
            </select>
            <button type="button" class="btn-outline-verde" wire:click="limpiarFiltros">Borrar filtros</button>
            <span class="small ms-auto" style="color:#849486;"><strong>{{ $recetas->total() }}</strong> recetas</span>
        </div>

        @if ($recetas->total() > 0)
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Receta</th>
                            <th>Rendimiento</th>
                            <th style="text-align:right;">Costo total</th>
                            <th style="text-align:right;">Precio neto</th>
                            <th style="text-align:right;">IVA</th>
                            <th style="text-align:right;">Precio venta</th>
                            <th style="text-align:right;">Precio c/IVA unidad</th>
                            <th>Estado</th>
                            <th style="text-align:right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recetas as $r)
                            <tr wire:key="rc-{{ $r->id }}">
                                <td>
                                    <div class="cell-main">{{ $r->titulo }}</div>
                                    <div class="cell-sub">{{ \App\Models\Receta::CATEGORIAS[$r->categoria] ?? $r->categoria }}</div>
                                </td>
                                <td>{{ number_format($r->rendimiento, 0, ',', '.') }} {{ $r->unidad_rendimiento }}</td>
                                <td style="text-align:right;">{{ $clp($r->costo_total) }}</td>
                                <td style="text-align:right;">{{ $clp($r->precio_neto) }}</td>
                                <td style="text-align:right;">{{ $clp($r->iva) }}</td>
                                <td style="text-align:right;" class="cell-main">{{ $clp($r->precio_venta) }}</td>
                                <td style="text-align:right;">{{ $clp($r->precio_venta_unidad) }}</td>
                                <td>
                                    <span class="badge-estado {{ $r->estado_id === 1 ? 'badge-activo' : 'badge-inactivo' }}">
                                        {{ \App\Models\Receta::ESTADOS[$r->estado_id] ?? '--' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="row-actions justify-content-end">
                                        <button type="button" class="icon-btn edit" wire:click="verReceta({{ $r->id }})" aria-label="Ver {{ $r->titulo }}" title="Ver receta">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </button>
                                        <a class="icon-btn edit" href="{{ route('recetas.editar', $r->id) }}" aria-label="Editar {{ $r->titulo }}" title="Editar">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                                <path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z" />
                                            </svg>
                                        </a>
                                        <button type="button" class="icon-btn edit" wire:click="recalcularCostos({{ $r->id }})"
                                            wire:confirm="¿Recalcular esta receta con los precios actuales de las materias primas?"
                                            aria-label="Recalcular costos" title="Recalcular costos">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-5">
                <p class="fw-bold mb-1" style="color:var(--verde-oscuro);">No se encontraron recetas</p>
                <p class="small mb-0" style="color:#849486;">Prueba con otros filtros o crea una nueva receta.</p>
            </div>
        @endif

        <div class="admin-pagination">
            <span class="info">
                @if ($recetas->total() > 0)
                    Mostrando {{ $recetas->firstItem() }}–{{ $recetas->lastItem() }} de {{ $recetas->total() }}
                @endif
            </span>
            <div class="d-flex gap-2">
                <button type="button" class="btn-outline-verde px-3" wire:click="previousPage" @disabled($recetas->onFirstPage())>← Anterior</button>
                <button type="button" class="btn-outline-verde px-3" wire:click="nextPage" @disabled(! $recetas->hasMorePages())>Siguiente →</button>
            </div>
        </div>
    </div>

    <!-- =============== MODAL: VER RECETA =============== -->
    <div wire:ignore.self class="modal fade admin-modal" id="modalReceta" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                @php $v = $this->recetaVista; @endphp
                <div class="modal-header">
                    <h2 class="modal-title">{{ $v?->titulo ?? 'Receta' }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    @if ($v)
                        <p class="mb-1" style="color:#849486;">
                            {{ \App\Models\Receta::CATEGORIAS[$v->categoria] ?? $v->categoria }}
                            · Rinde {{ number_format($v->rendimiento, 0, ',', '.') }} {{ $v->unidad_rendimiento }}
                            @if ($v->tiempo_preparacion) · Preparación {{ $v->tiempo_preparacion }} min @endif
                            @if ($v->tiempo_coccion) · Cocción {{ $v->tiempo_coccion }} min @endif
                        </p>
                        @if ($v->descripcion) <p>{{ $v->descripcion }}</p> @endif

                        <h3 class="h6 fw-bold mt-3" style="color:var(--verde-oscuro);">Ingredientes</h3>
                        <table class="admin-table mb-3">
                            <thead><tr><th>Materia prima</th><th style="text-align:right;">Cantidad</th><th style="text-align:right;">Costo neto</th></tr></thead>
                            <tbody>
                                @foreach ($v->ingredientes as $l)
                                    <tr>
                                        <td>{{ $l->materiaPrima?->titulo }}</td>
                                        <td style="text-align:right;">{{ rtrim(rtrim(number_format($l->cantidad, 3, ',', '.'), '0'), ',') }} {{ $l->unidad }}</td>
                                        <td style="text-align:right;">{{ $clpd($l->costo) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <h3 class="h6 fw-bold" style="color:var(--verde-oscuro);">Costos y precio</h3>
                        <table class="admin-table mb-3">
                            <tbody>
                                <tr><td>Ingredientes</td><td style="text-align:right;">{{ $clp($v->costo_ingredientes) }}</td></tr>
                                <tr><td>Costos fijos</td><td style="text-align:right;">{{ $clp($v->costos_fijos) }}</td></tr>
                                <tr><td class="fw-bold">Costo total</td><td style="text-align:right;" class="fw-bold">{{ $clp($v->costo_total) }}</td></tr>
                                <tr><td>Margen ({{ (float) $v->margen_porcentaje }}%)</td><td style="text-align:right;">{{ $clp($v->margen_monto) }}</td></tr>
                                <tr><td>Comisión tarjetas ({{ (float) $v->comision_porcentaje }}%)</td><td style="text-align:right;">{{ $clp($v->comision_monto) }}</td></tr>
                                <tr><td class="fw-bold">Precio neto</td><td style="text-align:right;" class="fw-bold">{{ $clp($v->precio_neto) }}</td></tr>
                                <tr><td>IVA</td><td style="text-align:right;">{{ $clp($v->iva) }}</td></tr>
                                <tr style="background:var(--crema-2);"><td class="fw-bold">Precio de venta con IVA</td><td style="text-align:right;color:var(--rojo);" class="fw-bold">{{ $clp($v->precio_venta) }}</td></tr>
                            </tbody>
                        </table>

                        <h3 class="h6 fw-bold" style="color:var(--verde-oscuro);">Paso a paso</h3>
                        @forelse ($v->pasos as $p)
                            <div class="d-flex gap-2 mb-2">
                                <span style="width:26px;height:26px;border-radius:50%;background:var(--verde);color:var(--crema);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.78rem;flex:none;">{{ $p->orden }}</span>
                                <p class="mb-0">{{ $p->descripcion }}</p>
                            </div>
                        @empty
                            <p class="mb-0" style="color:#849486;">Esta receta no tiene pasos registrados.</p>
                        @endforelse
                    @endif
                </div>
                <div class="modal-footer">
                    @if ($v)
                        <a href="{{ route('recetas.editar', $v->id) }}" class="btn-caprixo px-4 text-decoration-none">Editar receta</a>
                    @endif
                    <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</div>
