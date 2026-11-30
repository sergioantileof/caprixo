<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / <span>Proveedores</span></p>
            <h1>Proveedores</h1>
            <p>Administra los proveedores de materias primas y compras de Caprixo.</p>
        </div>
        <button type="button" class="btn-caprixo" wire:click="nuevoProveedor">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" style="vertical-align:-3px;margin-right:4px;">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            Agregar proveedor
        </button>
    </div>

    <div class="admin-panel">
        <div class="admin-toolbar">
            <div class="admin-toolbar-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="search" class="form-control" wire:model.live.debounce.300ms="busqueda" placeholder="Buscar por nombre o RUT...">
            </div>
            <select class="form-select" style="max-width:150px;" aria-label="Estado" wire:model.live="estado">
                <option value="">Todos</option>
                <option value="1">Activos</option>
                <option value="0">Inactivos</option>
            </select>
            <button type="button" class="btn-outline-verde" wire:click="limpiarFiltros">Borrar filtros</button>
            <span class="small ms-auto" style="color:#849486;"><strong>{{ $proveedores->total() }}</strong> proveedores</span>
        </div>

        @if ($proveedores->total() > 0)
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>RUT</th>
                            <th>Proveedor</th>
                            <th>Estado</th>
                            <th>Creado</th>
                            <th style="text-align:right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($proveedores as $p)
                            <tr wire:key="prv-{{ $p->id }}">
                                <td class="cell-sub" style="font-size:.9rem;">{{ $p->rut_formateado }}</td>
                                <td><div class="cell-main">{{ $p->titulo }}</div></td>
                                <td>
                                    <span class="badge-estado {{ $p->activo ? 'badge-activo' : 'badge-inactivo' }}">
                                        {{ $p->activo ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="cell-sub">{{ $p->created_at?->format('d-m-Y') }}</td>
                                <td>
                                    <div class="row-actions justify-content-end">
                                        <button type="button" class="icon-btn edit" wire:click="editarProveedor({{ $p->id }})" aria-label="Editar {{ $p->titulo }}" title="Editar">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                                <path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z" />
                                            </svg>
                                        </button>
                                        <button type="button" class="icon-btn {{ $p->activo ? 'delete' : 'edit' }}" wire:click="cambiarEstado({{ $p->id }})"
                                            wire:confirm="¿{{ $p->activo ? 'Desactivar' : 'Activar' }} a «{{ $p->titulo }}»?"
                                            aria-label="{{ $p->activo ? 'Desactivar' : 'Activar' }} {{ $p->titulo }}" title="{{ $p->activo ? 'Desactivar' : 'Activar' }}">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M18.36 6.64a9 9 0 1 1-12.73 0" /><line x1="12" y1="2" x2="12" y2="12" />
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
                <p class="fw-bold mb-1" style="color:var(--verde-oscuro);">No se encontraron proveedores</p>
                <p class="small mb-0" style="color:#849486;">Prueba con otro término de búsqueda o agrega un proveedor.</p>
            </div>
        @endif

        <div class="admin-pagination">
            <span class="info">
                @if ($proveedores->total() > 0)
                    Mostrando {{ $proveedores->firstItem() }}–{{ $proveedores->lastItem() }} de {{ $proveedores->total() }}
                @endif
            </span>
            <div class="d-flex gap-2">
                <button type="button" class="btn-outline-verde px-3" wire:click="previousPage" @disabled($proveedores->onFirstPage())>← Anterior</button>
                <button type="button" class="btn-outline-verde px-3" wire:click="nextPage" @disabled(! $proveedores->hasMorePages())>Siguiente →</button>
            </div>
        </div>
    </div>

    <!-- =============== MODAL: AGREGAR / EDITAR PROVEEDOR =============== -->
    <div wire:ignore.self class="modal fade admin-modal" id="modalProveedor" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">{{ $form->id ? 'Editar proveedor' : 'Agregar proveedor' }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit.prevent="{{ $form->id ? 'actualizarProveedor' : 'crearProveedor' }}">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label" for="prv_rut">RUT *</label>
                                {{-- Al salir del campo se ordena con puntos y guion (12.345.678-5) --}}
                                <input type="text" class="form-control" id="prv_rut" maxlength="12" placeholder="12.345.678-5" wire:model="form.rut"
                                    x-data
                                    x-on:blur="
                                        let v = $el.value.replace(/[^0-9kK]/g, '').toUpperCase();
                                        if (v.length > 1) {
                                            let cuerpo = v.slice(0, -1).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                                            $el.value = cuerpo + '-' + v.slice(-1);
                                            $el.dispatchEvent(new Event('input', { bubbles: true }));
                                        }
                                    ">
                                @error('form.rut') <span class="text-danger">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-7">
                                <label class="form-label" for="prv_titulo">Nombre o razón social *</label>
                                <input type="text" class="form-control" id="prv_titulo" maxlength="80" wire:model="form.titulo">
                                @error('form.titulo') <span class="text-danger">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="prv_activo" wire:model="form.activo">
                                    <label class="form-check-label" for="prv_activo">Proveedor activo</label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-caprixo px-4" wire:loading.attr="disabled">
                                {{ $form->id ? 'Guardar cambios' : 'Guardar proveedor' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
