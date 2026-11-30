<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / <span>Materias primas</span></p>
            <h1>Materias primas</h1>
            <p>Insumos y subproductos de Amasandería y Centro Market, con neto, IVA y neto por unidad.</p>
        </div>
        <a href="{{ route('materia.prima.crear') }}" class="btn-caprixo text-decoration-none">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" style="vertical-align:-3px;margin-right:4px;">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            Nueva materia prima
        </a>
        <a href="{{ route('materia.prima.importar') }}" class="btn-outline-verde px-3 text-decoration-none">Importar Excel/CSV</a>
    </div>

    <div class="admin-panel">
        <div class="admin-toolbar">
            <div class="admin-toolbar-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="search" class="form-control" wire:model.live.debounce.300ms="busqueda" placeholder="Buscar por título o proveedor...">
            </div>
            <select class="form-select" style="max-width:170px;" aria-label="Empresa" wire:model.live="empresa">
                <option value="">Todas las empresas</option>
                @foreach (\App\Models\MateriaPrima::EMPRESAS as $valor => $etiqueta)
                    <option value="{{ $valor }}">{{ $etiqueta }}</option>
                @endforeach
            </select>
            <select class="form-select" style="max-width:170px;" aria-label="Categoría" wire:model.live="categoria">
                <option value="">Todas las categorías</option>
                @foreach (\App\Models\MateriaPrima::CATEGORIAS as $valor => $etiqueta)
                    <option value="{{ $valor }}">{{ $etiqueta }}</option>
                @endforeach
            </select>
            <select class="form-select" style="max-width:150px;" aria-label="Estado" wire:model.live="estado">
                <option value="">Todos los estados</option>
                @foreach (\App\Models\MateriaPrima::ESTADOS as $valor => $etiqueta)
                    <option value="{{ $valor }}">{{ $etiqueta }}</option>
                @endforeach
            </select>
            <button type="button" class="btn-outline-verde" wire:click="limpiarFiltros">Borrar filtros</button>
            <span class="small ms-auto" style="color:#849486;"><strong>{{ $materias->total() }}</strong> registros</span>
        </div>

        @if ($materias->total() > 0)
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th role="button" wire:click="ordenar('titulo')">Título @if ($ordenPor === 'titulo') {{ $ordenDir === 'asc' ? '▲' : '▼' }} @endif</th>
                            <th role="button" wire:click="ordenar('empresa')">Empresa @if ($ordenPor === 'empresa') {{ $ordenDir === 'asc' ? '▲' : '▼' }} @endif</th>
                            <th role="button" wire:click="ordenar('categoria')">Categoría @if ($ordenPor === 'categoria') {{ $ordenDir === 'asc' ? '▲' : '▼' }} @endif</th>
                            <th>Proveedor</th>
                            <th>Formato</th>
                            <th role="button" style="text-align:right;" wire:click="ordenar('cantidad')">Cant. @if ($ordenPor === 'cantidad') {{ $ordenDir === 'asc' ? '▲' : '▼' }} @endif</th>
                            <th role="button" style="text-align:right;" wire:click="ordenar('precio')">Precio @if ($ordenPor === 'precio') {{ $ordenDir === 'asc' ? '▲' : '▼' }} @endif</th>
                            <th style="text-align:right;">Neto</th>
                            <th style="text-align:right;">IVA</th>
                            <th role="button" style="text-align:right;" wire:click="ordenar('neto_unidad')">Neto/unid. @if ($ordenPor === 'neto_unidad') {{ $ordenDir === 'asc' ? '▲' : '▼' }} @endif</th>
                            <th>Estado</th>
                            <th style="text-align:right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($materias as $m)
                            <tr wire:key="mp-{{ $m->id }}">
                                <td><div class="cell-main">{{ $m->titulo }}</div></td>
                                <td>{{ \App\Models\MateriaPrima::EMPRESAS[$m->empresa] ?? $m->empresa }}</td>
                                <td>{{ \App\Models\MateriaPrima::CATEGORIAS[$m->categoria] ?? $m->categoria }}</td>
                                <td>{{ $m->proveedor?->titulo }}</td>
                                <td>{{ \App\Models\MateriaPrima::FORMATOS[$m->formato] ?? $m->formato }}</td>
                                <td style="text-align:right;">{{ number_format($m->cantidad, 0, ',', '.') }}</td>
                                <td style="text-align:right;">${{ number_format($m->precio, 0, ',', '.') }}</td>
                                <td style="text-align:right;">${{ number_format($m->neto, 0, ',', '.') }}</td>
                                <td style="text-align:right;">${{ number_format($m->iva, 0, ',', '.') }}</td>
                                <td style="text-align:right;" class="cell-main">${{ number_format($m->neto_unidad, 2, ',', '.') }}</td>
                                <td>
                                    <span class="badge-estado {{ $m->estado_id === 1 ? 'badge-activo' : 'badge-inactivo' }}">
                                        {{ \App\Models\MateriaPrima::ESTADOS[$m->estado_id] ?? '--' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="row-actions justify-content-end">
                                        <button type="button" class="icon-btn edit" wire:click="editarMateriaPrima({{ $m->id }})" aria-label="Editar {{ $m->titulo }}">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                                <path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z" />
                                            </svg>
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
                <p class="fw-bold mb-1" style="color:var(--verde-oscuro);">No se encontraron materias primas</p>
                <p class="small mb-0" style="color:#849486;">Prueba con otros filtros.</p>
            </div>
        @endif

        <div class="admin-pagination">
            <span class="info">
                @if ($materias->total() > 0)
                    Mostrando {{ $materias->firstItem() }}–{{ $materias->lastItem() }} de {{ $materias->total() }}
                @endif
            </span>
            <div class="d-flex gap-2">
                <button type="button" class="btn-outline-verde px-3" wire:click="previousPage" @disabled($materias->onFirstPage())>← Anterior</button>
                <button type="button" class="btn-outline-verde px-3" wire:click="nextPage" @disabled(! $materias->hasMorePages())>Siguiente →</button>
            </div>
        </div>
    </div>

    <!-- =============== MODAL: EDITAR =============== -->
    <div wire:ignore.self class="modal fade admin-modal" id="modalEditar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">Editar materia prima @if ($form->id) #{{ $form->id }} @endif</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit.prevent="actualizarMateriaPrima">
                        @include('partials.materia-prima-campos', ['proveedores' => $proveedores])

                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-caprixo px-4" wire:loading.attr="disabled" wire:target="actualizarMateriaPrima">Guardar cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
