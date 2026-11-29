<div>
    <div class="admin-page-head">
        <div>
            {{-- <p class="admin-breadcrumb">Admin Caprixo / <span>Subcategorías</span></p> --}}
            <h1>Subcategorías</h1>
            <p>Agrega, edita o elimina subcategorías del catálogo de Caprixo.</p>
        </div>
        <button type="button" class="btn-caprixo" data-bs-toggle="modal" data-bs-target="#modalSubcategoria">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                stroke-linecap="round" style="vertical-align:-3px;margin-right:4px;">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            Agregar Subcategoría
        </button>
    </div>

    <div class="admin-panel">
        <div class="admin-toolbar">
            <div class="admin-toolbar-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="search" class="form-control" wire:model.live="tituloSubcategoria" placeholder="Buscar subcategoría...">
            </div>
            <select class="form-select" id="filtroCategoriaProducto" style="max-width:220px;" wire:model.live="categoriaIdFiltro">
                <option value="">Todas las Categorías</option>
                @foreach($categorias as $categoria)
                    <option value="{{$categoria->id}}">{{ucwords($categoria->titulo)}}</option>
                @endforeach
            </select>
            <span class="small ms-auto" style="color:#849486;">
                <span id="contadorProductos">{{$subcategorias->count()}}</span>
                subcategorías
            </span>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>&nbsp;</th>
                        <th>Imagen</th>
                        <th>Título</th>
                        <th>Categoría</th>
                        <th>Público</th>
                        <th>Productos</th>
                        <th>Estado</th>
                        <th style="text-align:right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($subcategorias as $in => $subcategoria)
                        <tr>
                            <td>
                                <input type="checkbox" class="form-check-input" wire:model="ids.{{$subcategoria->id}}">
                            </td>
                            <td>
                                <img src="{{$subcategoria->imagen}}" alt="{{$subcategoria->titulo}}" width="100">
                            </td>                            
                            <td>
                                <div class="cell-prod">
                                    <div>
                                        <div class="cell-main">
                                            {{ucwords($subcategoria->titulo)}}
                                        </div>
                                        <div class="cell-sub">{{$subcategoria->id}}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                {{ucwords($subcategoria->categoriaAdmin->titulo ?? '')}}
                            </td>
                            <td>
                                {{$subcategoria->publico ? 'SI' : 'NO'}}
                            </td>                              
                            <td>
                                {{$subcategoria->productos->count()}}
                            </td>                             
                            <td>
                                <span class="badge-estado @if($subcategoria->activo === true) badge-activo @else badge-inactivo @endif">
                                    {{$subcategoria->activo ? 'Activo' : 'Inactivo'}}
                                </span>
                            </td>
                            <td>
                                <div class="row-actions justify-content-end">
                                    <button type="button" class="icon-btn edit" wire:click="editar({{$subcategoria->id}})" title="Editar {{ucwords($subcategoria->titulo)}}">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-labelledby="iconEditarTitulo">
                                            <title id="iconEditarTitulo">Editar</title>
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                            <path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z"/>
                                        </svg>
                                    </button>                             
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div id="productosVacio" class="text-center py-5 d-none">
            <p class="fw-bold mb-1" style="color:var(--verde-oscuro);">No se encontraron productos</p>
            <p class="small mb-0" style="color:#849486;">Prueba con otro término de búsqueda o categoría.</p>
        </div>
    </div>

    <!-- =============== MODAL: AGREGAR / EDITAR PRODUCTO =============== -->
    <div wire:ignore.self class="modal fade admin-modal" id="modalSubcategoria" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalSubcategoriaTitulo">
                        Agregar Subcategoría
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit.prevent="@if($accion === 'agregar') crear @elseif($accion === 'editar') actualizar @endif">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label" for="titulo">Título *</label>
                                <input type="text" class="form-control @error('titulo') is-invalid @enderror" wire:model="titulo">
                                @error('titulo')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                            <div class="col-md-12">
                                <label class="form-label" for="imagen">URL de imagen *</label>
                                <input type="url" class="form-control @error('imagen') is-invalid @enderror" wire:model="imagen" placeholder="https://...">
                                @error('imagen')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                            <div class="col-md-12">
                                <label class="form-label" for="descripcion">Descripción *</label>
                                <textarea type="url" class="form-control @error('descripcion') is-invalid @enderror" wire:model="descripcion"></textarea>
                                @error('descripcion')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>   
                            <div class="col-md-12">
                                <label class="form-label" for="productoId">Categoría *</label>
                                <select class="form-select @error('categoriaId') is-invalid @enderror" wire:model="categoriaId">
                                    <option value="">Elegir...</option>
                                    @foreach($categorias as $categoria)
                                        <option value="{{$categoria->id}}">{{ucwords($categoria->titulo)}}</option>
                                    @endforeach
                                </select>
                                @error('categoriaId')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" wire:model="publico">
                                    <label class="form-check-label small" for="publico">Público en la Web (visible en la tienda)</label>
                                </div>
                                @error('publico')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>                            
                            <div class="col-12">
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" wire:model="activo">
                                    <label class="form-check-label small" for="activo">Activo</label>
                                </div>
                                @error('activo')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror                                
                            </div>
                        </div>
                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-caprixo px-4">
                                @if($accion === 'agregar')
                                    Guardar Subcategoría
                                @elseif($accion === 'editar')
                                    Actualizar Subcategoría
                                @endif
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>