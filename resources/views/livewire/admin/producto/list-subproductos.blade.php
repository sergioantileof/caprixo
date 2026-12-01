<div>
    <div class="admin-page-head">
        <div>
            {{-- <p class="admin-breadcrumb">Admin Caprixo / <span>Subproductos</span></p> --}}
            <h1>Subproductos</h1>
            <p>Agrega, edita o elimina Subproductos del catálogo de Caprixo.</p>
        </div>
        <button type="button" class="btn-caprixo" wire:click="nuevo">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                stroke-linecap="round" style="vertical-align:-3px;margin-right:4px;">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            Agregar Subproductos
        </button>
    </div>

    <div class="admin-panel">
        <div class="admin-toolbar">
            <div class="admin-toolbar-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="search" class="form-control" wire:model.live="tituloSubproducto" placeholder="Buscar subproducto...">
            </div>
            <div class="admin-toolbar-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="search" class="form-control" wire:model.live="codigoBarraFiltro" placeholder="Buscar por código de barras...">
            </div>            
            <select class="form-select" style="max-width: 150px;" wire:model.live="categoriaIdFiltro">
                <option value="">Todas las Categorías</option>
                @foreach($categorias as $categoria)
                    <option value="{{$categoria->id}}">{{ucwords($categoria->titulo)}}</option>
                @endforeach
            </select> 
            <select class="form-select" style="max-width: 150px;" wire:model.live="subcategoriaIdFiltro">
                <option value="">Todas las Subcategorías</option>
                @foreach($subcategorias as $subcategoria)
                    <option value="{{$subcategoria->id}}">{{ucwords($subcategoria->titulo)}}</option>
                @endforeach
            </select>            
            <select class="form-select" style="max-width: 150px;" wire:model.live="productoIdFiltro">
                <option value="">Todos los Productos</option>
                @foreach($productos as $producto)
                    <option value="{{$producto->id}}">{{ucwords($producto->titulo)}}</option>
                @endforeach
            </select>
            <button type="button" class="btn-caprixo" data-bs-toggle="modal" wire:click="formInventario">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                    stroke-linecap="round" style="vertical-align:-3px;margin-right:4px;">
                    <line x1="12" y1="5" x2="12" y2="19" />
                    <line x1="5" y1="12" x2="19" y2="12" />
                </svg>
                Inventario
            </button>            
            <span class="small ms-auto" style="color:#849486;">
                <span id="contadorProductos">{{$subproductos->count()}}</span>
                Subproductos
            </span>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>&nbsp;</th>
                        <th>Producto</th>
                        <th>Código Barra</th>
                        <th>Categoría / Subcategoría</th>
                        <th>Stock</th>
                        <th>Precio</th>
                        <th>Público</th>
                        <th>Estado</th>
                        <th style="text-align:right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($subproductos as $in => $subproducto)
                        <tr>
                            <td>
                                <input type="checkbox" class="form-check-input" wire:model="ids.{{$subproducto->id}}">
                            </td>
                            <td>
                                <div class="cell-prod">
                                    <img src="{{$subproducto->imagen}}" alt="{{$subproducto->slug}}">
                                    <div>
                                        <div class="cell-main">
                                            {{ucwords($subproducto->producto->titulo)}} {{ucwords($subproducto->subtitulo)}}
                                        </div>
                                        <div class="cell-sub">{{$subproducto->id}}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                {{$subproducto->codigo_barra}}
                            </td>
                            <td>
                                {{ucwords($subproducto->producto->subcategoria->categoria->titulo ?? '')}} / {{ucwords($subproducto->producto->subcategoria->titulo ?? '')}}
                            </td>
                            <td class="cell-main">
                                {{number_format($subproducto->cantidad, 0, ',', '.')}}
                            </td>
                            <td class="cell-main">
                                ${{number_format($subproducto->precio, 0, ',', '.')}}
                            </td>
                            <td>
                                {{$subproducto->publico ? 'SI' : 'NO'}}
                            </td>                             
                            <td>
                                <span class="badge-estado @if($subproducto->estado->id === 1) badge-activo @else badge-inactivo @endif">
                                    {{ucwords($subproducto->estado->titulo)}}
                                </span>
                            </td>
                            <td>
                                <div class="row-actions justify-content-end">
                                    <button type="button" class="icon-btn edit" wire:click="editar({{$subproducto->id}})" title="Editar {{ucwords($subproducto->subtitulo)}}">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-labelledby="iconEditarTitulo">
                                            <title id="iconEditarTitulo">Editar</title>
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                            <path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z"/>
                                        </svg>
                                    </button>
                                    <button type="button" class="icon-btn delete" wire:click="eliminar({{$subproducto->id}})" title="{{ucwords($subproducto->subtitulo)}}">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-labelledby="iconEliminarTitulo">
                                            <title id="iconEliminarTitulo">Eliminar</title>
                                            <path d="M3 6h18"/>
                                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                        </svg>
                                    </button>
                                    <button type="button" class="icon-btn delete" wire:click="listarImagenes({{$subproducto->id}})" title="{{ucwords($subproducto->subtitulo)}}">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-labelledby="iconImagenTitulo">
                                            <title id="iconImagenTitulo">Imágenes</title>
                                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                            <circle cx="8.5" cy="8.5" r="1.5"/>
                                            <polyline points="21 15 16 10 5 21"/>
                                        </svg>
                                    </button>
                                    <button type="button" class="icon-btn delete" wire:click="listarAtributos({{$subproducto->id}})" title="{{ucwords($subproducto->subtitulo)}}">                                    
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" role="img" aria-labelledby="iconEngranajeTitulo">
                                            <title id="iconEngranajeTitulo">Atributos</title>
                                            <circle cx="12" cy="12" r="3"/>
                                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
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
    <div wire:ignore.self class="modal fade admin-modal" id="modalProducto" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalProductoTitulo">
                        {{ $accion === 'editar' ? 'Editar subproducto' : 'Agregar subproducto' }}
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit.prevent="@if($accion === 'agregar') crear @elseif($accion === 'editar') actualizar @endif">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label" for="subtitulo">Subtítulo *</label>
                                <input type="text" class="form-control @error('form.subtitulo') is-invalid @enderror" wire:model="form.subtitulo">
                                @error('form.subtitulo')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                            <div class="col-md-5">
                                <label class="form-label" for="productoId">Producto *</label>
                                <select class="form-select @error('form.productoId') is-invalid @enderror" wire:model="form.productoId">
                                    <option value="">Elegir...</option>
                                    @foreach($productos as $producto)
                                        <option value="{{$producto->id}}">{{ucwords($producto->titulo)}}</option>
                                    @endforeach
                                </select>
                                @error('form.productoId')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                            {{-- <div class="col-md-4">
                                <label class="form-label" for="precio">Precio Compra (CLP) *</label>
                                <input type="number" class="form-control @error('precioCompra') is-invalid @enderror" wire:model.live.debounce.500ms="precioCompra" min="0" step="10">
                                @error('precioCompra')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="precio">Precio Compra Neto (CLP) *</label>
                                <input type="number" class="form-control @error('precioCompraNeto') is-invalid @enderror" wire:model="precioCompraNeto" min="0" step="10">
                                @error('precioCompraNeto')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div> --}}

                            <div class="col-md-4">
                                <label class="form-label" for="proveedorId">Proveedor <span class="text-muted small">(opcional)</span></label>
                                <select class="form-select @error('form.proveedorId') is-invalid @enderror" wire:model="form.proveedorId">
                                    <option value="">Sin proveedor</option>
                                    @foreach($proveedores as $proveedor)
                                        <option value="{{$proveedor->id}}">{{ucwords($proveedor->titulo)}}@if(isset($proveedor->activo) && !$proveedor->activo) (inactivo)@endif</option>
                                    @endforeach
                                </select>
                                @error('form.proveedorId')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="precioCompraNeto">Precio Compra Neto (CLP) <span class="text-muted small">(opcional)</span></label>
                                <input type="number" class="form-control @error('form.precioCompraNeto') is-invalid @enderror" wire:model="form.precioCompraNeto" min="0" step="0.01">
                                @error('form.precioCompraNeto')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="precio">Precio Venta (CLP) *</label>
                                <input type="number" class="form-control @error('form.precio') is-invalid @enderror" wire:model="form.precio" min="0" step="1">
                                @error('form.precio')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>


                            <div class="col-12">
                                <label class="form-label" for="imagen">URL de imagen *</label>
                                <input type="url" class="form-control @error('form.imagen') is-invalid @enderror" wire:model="form.imagen" placeholder="https://...">
                                @error('form.imagen')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                          <div class="col-md-3">
                                <label class="form-label" for="tipo_venta">Tipo de Venta *</label>
                                <select class="form-select @error('form.tipo_venta') is-invalid @enderror" wire:model="form.tipo_venta">
                                    <option value="">Elegir...</option>
                                    <option value="precio">Precio</option>
                                    <option value="unidad">Unidad</option>
                                </select>
                                @error('form.tipo_venta')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>                            
                            <div class="col-md-9">
                                <label class="form-label" for="codigo_barra">Código de Barra *</label>
                                <input type="text" class="form-control @error('form.codigo_barra') is-invalid @enderror" wire:model="form.codigo_barra">
                                @error('form.codigo_barra')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>                            
                            <div class="col-12">
                                <label class="form-label" for="descripcion">Descripción *</label>
                                <textarea class="form-control @error('form.descripcion') is-invalid @enderror" wire:model="form.descripcion" rows="5"></textarea>
                                @error('form.descripcion')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" wire:model="form.publico">
                                    <label class="form-check-label small" for="publico">Público en la Web (visible en la tienda)</label>
                                </div>
                                @error('form.publico')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div> 
                            <div class="col-12">
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" wire:model="form.activo">
                                    <label class="form-check-label small" for="prodActivo">Producto Activo</label>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-caprixo px-4">
                                @if($accion === 'agregar')
                                    Guardar Producto
                                @elseif($accion === 'editar')
                                    Actualizar Producto
                                @endif
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- =============== MODAL: AGREGAR / LISTAR IMAGENES =============== -->
    <div wire:ignore.self class="modal fade admin-modal" id="modalProductoImagenes" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalProductoImagenesTitulo">
                        Imagenes
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12 mb-3 d-flex justify-content-end">
                            <button type="button" class="btn-caprixo" data-bs-toggle="modal" wire:click="agregarImagen">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                    stroke-linecap="round" style="vertical-align:-3px;margin-right:4px;">
                                    <line x1="12" y1="5" x2="12" y2="19" />
                                    <line x1="5" y1="12" x2="19" y2="12" />
                                </svg>
                                Agregar Imagen
                            </button>
                        </div>
                        <div class="col-12">
                            @empty(!$imagenes)
                                <div class="admin-table-wrap">
                                    <table class="admin-table">
                                        <thead>
                                            <tr>
                                                <th>Imagen</th>
                                                <th>Título</th>
                                                <th>URL</th>
                                                <th style="text-align:right;">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($imagenes as $imagen)
                                                <tr>
                                                    <td>
                                                        <div class="cell-prod">
                                                            <img src="{{$imagen->imagen}}" alt="{{$imagen->titulo}}">
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="cell-prod">
                                                            <div>
                                                                <div class="cell-main">
                                                                    {{ucwords($imagen->titulo)}}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>                                            
                                                    <td>
                                                        {{ucwords($imagen->imagen)}}
                                                    </td>
                                                    <td>
                                                        <div class="row-actions justify-content-end">
                                                            <button type="button" class="icon-btn edit" wire:click="editarImagen({{$imagen->id}})" title="Editar {{ucwords($imagen->titulo)}}">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                                    <path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z"/>
                                                                </svg>
                                                            </button>
                                                            <button type="button" class="icon-btn delete" wire:click="eliminarImagen({{$imagen->id}})" title="{{ucwords($imagen->titulo)}}">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                                    <path d="M3 6h18"/>
                                                                    <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                                                </svg>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endempty
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- =============== MODAL: AGREGAR / EDITAR IMAGENES =============== -->
    <div wire:ignore.self class="modal fade admin-modal" id="modalProductoImagenesEditar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalProductoImagenesEditarTitulo">
                        Editar Imagenes
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit.prevent="@if($accionImagen === 'agregar') crearImagen @elseif($accionImagen === 'editar') actualizarImagen @endif">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label" for="tituloImagen">Título Imagen *</label>
                                <input type="text" class="form-control @error('tituloImagen') is-invalid @enderror" wire:model="tituloImagen">
                                @error('tituloImagen')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                            <div class="col-md-12">
                                <label class="form-label" for="urlImagen">URL Imagen *</label>
                                <input type="text" class="form-control @error('urlImagen') is-invalid @enderror" wire:model="urlImagen">
                                @error('urlImagen')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                        </div>
                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                            <button type="button" class="btn-caprixo px-4" wire:click="listarImagenes({{$idSubproducto}})">Imágenes</button>
                            <button type="submit" class="btn-caprixo px-4">
                                @if($accionImagen === 'agregar') Crear Imagen @elseif($accionImagen === 'editar') Actualizar Imagen @endif
                            </button>
                        </div>
                    </form>
                    
                </div>
            </div>
        </div>
    </div>    

    <!-- =============== MODAL: AGREGAR / LISTAR ATRIBUTOS =============== -->
    <div wire:ignore.self class="modal fade admin-modal" id="modalProductoAtributos" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalProductoAtributosTitulo">
                        Atributos
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12 mb-3 d-flex justify-content-end">
                            <button type="button" class="btn-caprixo" data-bs-toggle="modal" wire:click="agregarAtributo">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                    stroke-linecap="round" style="vertical-align:-3px;margin-right:4px;">
                                    <line x1="12" y1="5" x2="12" y2="19" />
                                    <line x1="5" y1="12" x2="19" y2="12" />
                                </svg>
                                Agregar Atributo
                            </button>
                        </div>
                        <div class="col-12">                    
                            @empty(!$atributos)
                                <div class="admin-table-wrap">
                                    <table class="admin-table">
                                        <thead>
                                            <tr>
                                                <th>Título</th>
                                                <th>Valor</th>
                                                <th>Tipo</th>
                                                <th style="text-align:right;">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($atributos as $atributo)
                                                <tr>
                                                    <td>
                                                    <div class="cell-prod">
                                                        <div>
                                                            <div class="cell-main">
                                                                {{ucwords($atributo->titulo)}}
                                                            </div>
                                                        </div>
                                                    </div>
                                                    </td>
                                                    <td>
                                                        {{ucwords($atributo->valor)}}
                                                    </td>
                                                    <td>
                                                        {{ucwords($atributo->tipo)}}
                                                    </td>
                                                    <td>
                                                        <div class="row-actions justify-content-end">
                                                            <button type="button" class="icon-btn edit" wire:click="editarAtributo({{$atributo->id}})" title="Editar {{ucwords($atributo->titulo)}}">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                                    <path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z"/>
                                                                </svg>
                                                            </button>
                                                            <button type="button" class="icon-btn delete" wire:click="editarAtributo({{$atributo->id}})" title="{{ucwords($atributo->titulo)}}">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                                    <path d="M3 6h18"/>
                                                                    <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                                                </svg>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endempty
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- =============== MODAL: AGREGAR / EDITAR ATRIBUTOS =============== -->
    <div wire:ignore.self class="modal fade admin-modal" id="modalProductoAtributosEditar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalProductoAtributosEditarTitulo">
                        Editar Atributos
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit.prevent="@if($accionAtributo === 'agregar') crearAtributo @elseif($accionAtributo === 'editar') actualizarAtributo @endif">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label" for="tituloAtributo">Título Atributo *</label>
                                <input type="text" class="form-control @error('tituloAtributo') is-invalid @enderror" wire:model="tituloAtributo">
                                @error('tituloAtributo')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                            <div class="col-md-12">
                                <label class="form-label" for="valorAtributo">Valor Atributo *</label>
                                <input type="text" class="form-control @error('valorAtributo') is-invalid @enderror" wire:model="valorAtributo">
                                @error('valorAtributo')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                            <div class="col-md-12">
                                <label class="form-label" for="tipoAtributo">Tipo Atributo *</label>
                                <select class="form-select @error('tipoAtributo') is-invalid @enderror" wire:model="tipoAtributo">
                                    <option value="">Elegir...</option>
                                    <option value="especifico">Especifico</option>
                                    <option value="general">General</option>
                                </select>                                
                                @error('tipoAtributo')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>                            
                        </div>
                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                            <button type="button" class="btn-caprixo px-4" wire:click="listarAtributos({{$idSubproducto}})">Atributos</button>
                            <button type="submit" class="btn-caprixo px-4">
                                @if($accionAtributo === 'agregar') Crear Atributo @elseif($accionAtributo === 'editar') Actualizar Atributo @endif
                            </button>
                        </div>
                    </form>
                    
                </div>
            </div>
        </div>
    </div>  
    
    
    <!-- =============== MODAL: MODIFICAR INVENTARIO =============== -->
    <div wire:ignore.self class="modal fade admin-modal" id="modalProductoInventario" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalProductoInventarioTitulo">
                        Inventario
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit.prevent="actualizarInventario">
                        <div class="row">
                            <div class="col-12">                    
                                @empty(!$inventarioSubproductos)
                                    <div class="admin-table-wrap">
                                        <table class="admin-table">
                                            <thead>
                                                <tr>
                                                    <th>Producto</th>
                                                    <th>Nueva Cantidad</th>
                                                    <th>Cantidad Actual</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($inventarioSubproductos as $inventarioSubproducto)
                                                    <tr>
                                                        <td>
                                                            <div class="cell-prod">
                                                                <div>
                                                                    <div class="cell-main">
                                                                        {{ucwords($inventarioSubproducto->producto->titulo)}} 
                                                                        {{ucwords($inventarioSubproducto->subtitulo)}} 
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <input type="number" class="form-control" wire:model="inventariosCantidades.{{$inventarioSubproducto->id}}">
                                                        </td>
                                                        <td>
                                                            {{ucwords($inventarioSubproducto->cantidad)}}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endempty
                            </div>
                        </div>
                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-caprixo px-4">Actualizar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>    
</div>
