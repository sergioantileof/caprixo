<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / <span>Compras</span></p>
            <h1>Recepción de Productos</h1>
            @if($metodoBusqueda === 'codigo')
                <p>Escanea el código de barras de cada producto para registrar la recepción.</p>
            @elseif($metodoBusqueda === 'nombre')
                <p>Ingresa el nombre de cada producto para registrar la recepción.</p>
            @endif            
        </div>
        <div class="d-flex gap-2 align-items-center">
            @if($metodoBusqueda === 'codigo')
                <button type="button" class="btn btn-success" wire:click="cambiarModoBusqueda('nombre')">Buscar por Producto</button>
            @elseif($metodoBusqueda === 'nombre')
                <button type="button" class="btn btn-success" wire:click="cambiarModoBusqueda('codigo')">Buscar por Código</button>
            @endif
        </div>
    </div>

    <div class="row g-3">

        <!-- ================= COLUMNA PRINCIPAL: ESCÁNER + TICKET ================= -->
        <div class="col-lg-8">

            <div class="pos-scan-panel">

                @if($metodoBusqueda === 'codigo')

                    <div class="pos-scan-input-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M3 5v14" />
                            <path d="M7 5v14" />
                            <path d="M10 5v14" />
                            <path d="M14 5v14" />
                            <path d="M17 5v14" />
                            <path d="M21 5v14" />
                        </svg>
                        <input type="text" wire:model="codigoBarra" wire:keydown.enter="buscarProductoCodigoBarra" id="posScanInput" class="pos-scan-input" placeholder="Escanea el código de barras del producto..." autocomplete="off" inputmode="text" autofocus>
                    </div>
                @elseif($metodoBusqueda === 'nombre')

                    <div class="pos-scan-input-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M3 5v14" />
                            <path d="M7 5v14" />
                            <path d="M10 5v14" />
                            <path d="M14 5v14" />
                            <path d="M17 5v14" />
                            <path d="M21 5v14" />
                        </svg>
                        <input type="text" wire:model="productoNombre" wire:keydown.enter="buscarProductoNombre" id="posScanInput" class="pos-scan-input" placeholder="Ingresa el nombre del producto..." autocomplete="off" inputmode="text" autofocus>
                    </div>
                @endif

                <div class="pos-scan-status">
                    <span class="dot-live"></span>
                    Lector listo &mdash; el foco vuelve aquí automáticamente después de cada producto
                </div>
            </div>

            <div class="admin-panel">
                <div class="admin-panel-head">
                    <h2>Detalle de la recepción</h2>
                    <span class="small" id="posContadorItems" style="color:#849486;">{{$totalProductos}} productos</span>
                </div>
                <div id="posTicketBody">
                    @if( (count($cartCaja) > 0) )
                        <table class="table">
                            <thead>
                                <tr>
                                    <th style="min-width:90px;text-align:left;">Imagen</th>
                                    <th style="min-width:350px;text-align:left;">Producto</th>
                                    <th style="min-width:90px;text-align:center;">Precio</th>
                                    <th style="min-width:90px;text-align:center;">Cantidad</th>
                                    <th style="min-width:90px;text-align:center;">Neto</th>
                                    <th style="min-width:90px;text-align:center;">IVA</th>
                                    <th style="min-width:90px;text-align:center;">Bruto</th>
                                    <th>&nbsp;</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($cartCaja as $c => $producto)
                                    <tr>
                                        <td style="min-width:90px;text-align:left;">
                                            <img src="{{ $producto['imagen'] }}" alt="{{ $producto['subtitulo'] }}" width="50" height="50">
                                        </td>
                                        <td style="min-width:350px;text-align:left;">
                                            {{ $producto['subtitulo'] }}
                                        </td>
                                        <td style="min-width:90px;text-align:center;">
                                            <input type="number" class="form-control" min="1" max="999999" wire:model.live="cartCaja.{{$c}}.precio" wire:keydown.enter="recalcularCarroCompras">
                                        </td>
                                        <td style="min-width:90px;text-align:center;">
                                            <input type="number" class="form-control" min="1" max="999" wire:model.live="cartCaja.{{$c}}.cantidad" wire:keydown.enter="recalcularCarroCompras">
                                        </td>
                                        <td style="min-width:90px;text-align:center;">
                                           {{ number_format($cartCaja[$c]['neto'], 0, ',', '.') }}
                                        </td>
                                        <td style="min-width:90px;text-align:center;">
                                           {{ number_format($cartCaja[$c]['iva'], 0, ',', '.') }}
                                        </td>
                                        <td style="min-width:90px;text-align:center;">
                                           {{ number_format($cartCaja[$c]['bruto'], 0, ',', '.') }}
                                        </td>
                                        <td>
                                            <button type="button" class="icon-btn delete" wire:click="eliminarProducto({{$producto['subproductoId']}})">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                    stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M3 6h18" />
                                                    <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endempty

                    
                    @if( (count($cartCaja) === 0) && empty($productos))
                        <div class="pos-ticket-empty">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M3 5v14" />
                                <path d="M7 5v14" />
                                <path d="M10 5v14" />
                                <path d="M14 5v14" />
                                <path d="M17 5v14" />
                                <path d="M21 5v14" />
                            </svg>
                            <p class="fw-bold mb-1" style="color:var(--verde-oscuro);">Escanea un producto para comenzar</p>
                            <p class="small mb-0">El ticket se arma solo a medida que lees los códigos de barra.</p>
                        </div>
                    @endempty


                    
                    @empty(!$productos)
                    
                        <div class="repulgue my-3" style="--repulgue-color: var(--crema-2);"></div>
                        <h5>Productos encontrados</h5>
                        @foreach($productos as $p => $producto)
                            <div class="pos-ticket-row" data-idx="${idx}">
                                <img src="{{ $producto->imagen }}" alt="{{ $producto->subtitulo }}">
                                <div>
                                    <div class="cell-main">
                                        {{ucwords($producto->producto->titulo)}} {{ucwords($producto->subtitulo)}} ({{$producto->cantidad}})
                                    </div>
                                </div>
                                <div class="cell-main" style="min-width:76px;text-align:right;">
                                    ${{number_format($producto->precio, 0, ',', '.')}}
                                </div>
                                <button type="button" class="btn btn-danger" wire:click="agregarProducto({{$producto->id}})">
                                    Seleccionar
                                </button>
                            </div>
                        @endforeach
                    @endempty
                </div>
            </div>
        </div>

        <!-- ================= COLUMNA LATERAL: TOTALES / DESCUENTO / PAGO ================= -->
        <div class="col-lg-4">
            <div class="admin-panel" style="position:sticky; top:90px;">
                <h2 class="h6 mb-3">Proveedor</h2>
                <div class="d-flex gap-2 mb-3">
                    <select class="form-select" wire:model.live="proveedorId">
                        <option value="">Elegir...</option>
                        @foreach($proveedores as $proveedor)
                            <option value="{{$proveedor->id}}">{{$proveedor->rut}}-{{ucwords($proveedor->dv)}} {{ucwords($proveedor->titulo)}}</option>
                        @endforeach
                    </select>
                </div>
                <h2 class="h6 mb-3">Fecha de Compra</h2>
                <div class="d-flex gap-2 mb-3">
                    <input type="date" class="form-control" wire:model.live="fechaCompra">
                </div>
                <h2 class="h6 mb-3">Número Documento</h2>
                <div class="d-flex gap-2 mb-3">
                    <input type="text" class="form-control" wire:model="numeroDocumento">
                </div>
                <h2 class="h6 mb-3">Tipo de Documento</h2>
                <div class="d-flex gap-2 mb-3">
                    <select class="form-select" wire:model="tipoDocumento">
                        <option value="">Elegir...</option>
                        <option value="boleta">Boleta</option>
                        <option value="factura afecta">Factura Afecta</option>
                        <option value="factura excenta">Factura Excenta</option>
                    </select>
                </div>

                <div class="repulgue my-3" style="--repulgue-color: var(--crema-2);"></div>

                <div class="pos-totales">
                    <div class="row-line"><span>IVA</span><span id="posSubtotal">${{ number_format($ivaTotal, 0, ',', '.') }}</span></div>
                    <div class="row-line row-descuento"><span>Neto</span><span id="posDescuentoValor">${{ number_format($netoTotal, 0, ',', '.') }}</span></div>
                    <div class="row-total"><span>Bruto</span><span class="amount" id="posTotal">${{ number_format($brutoTotal, 0, ',', '.') }}</span></div>
                </div>

                <div class="repulgue my-3" style="--repulgue-color: var(--crema-2);"></div>

                <h2 class="h6 mb-3">Medio de pago</h2>
                <div class="pos-pay-grid" id="posMediosPago">
                    <button type="button" class="pos-pay-btn @if($medioPago === 'efectivo') active @endif" wire:click="asignaMedioPago('efectivo')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="6" width="20" height="12" rx="2" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        Efectivo
                    </button>
                    <button type="button" class="pos-pay-btn @if($medioPago === 'debito') active @endif" wire:click="asignaMedioPago('debito')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="1" y="4" width="22" height="16" rx="2" />
                            <line x1="1" y1="10" x2="23" y2="10" />
                        </svg>
                        Débito
                    </button>
                    <button type="button" class="pos-pay-btn @if($medioPago === 'credito') active @endif" wire:click="asignaMedioPago('credito')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="1" y="4" width="22" height="16" rx="2" />
                            <line x1="1" y1="10" x2="23" y2="10" />
                        </svg>
                        Crédito
                    </button>
                    <button type="button" class="pos-pay-btn @if($medioPago === 'transferencia') active @endif" wire:click="asignaMedioPago('transferencia')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="3" y1="21" x2="21" y2="21" />
                            <path d="M5 21V10M10 21V10M14 21V10M19 21V10" />
                            <path d="M2 10l10-6 10 6" />
                        </svg>
                        Transferencia
                    </button>
                </div>

                <button type="button" class="pos-cobrar-btn" wire:click="agregarCompra" @if(empty($cartCaja)) disabled @endif>
                    Ingresar Compra
                </button>
                <button type="button" class="btn-outline-verde w-100 mt-2" wire:click="resetearCompra">
                    Cancelar Compra
                </button>

                <p class="pos-numpad-hint mt-3 mb-0">Tras registrar, el lector queda listo automáticamente para la siguiente venta.</p>
            </div>
        </div>
    </div>

    <!-- =============== MODAL: AGREGAR NUEVO CLIENTE =============== -->
    {{-- <div wire:ignore.self class="modal fade admin-modal" id="modalCliente" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalClienteTitulo">
                        Agregar Cliente
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit.prevent="crearCliente">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label" for="name">Nombre *</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror" wire:model="name">
                                @error('name')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                            <div class="col-md-12">
                                <label class="form-label" for="lastname">Apellidos *</label>
                                <input type="text" class="form-control @error('lastname') is-invalid @enderror" wire:model="lastname">
                                @error('lastname')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                            <div class="col-md-12">
                                <label class="form-label" for="email">Email *</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" wire:model="email">
                                @error('email')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>
                            <div class="col-md-12">
                                <label class="form-label" for="celular">Celular *</label>
                                <input type="text" class="form-control @error('celular') is-invalid @enderror" wire:model="celular" placeholder="912345678">
                                @error('celular')
                                    <span class="text-danger">{{$message}}</span> 
                                @enderror
                            </div>                            
                                                       
                        </div>
                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-caprixo px-4">Guardar Cliente</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div> --}}

@push('js')
    <script>
        $('#clienteId').select2({placeholder: 'Selecciona un Cliente', allowClear: true});
        $('#clienteId').on('change', function (e) {
            let data = $(this).val();
            @this.set('clienteId', data); // Sincroniza con tu propiedad en PHP
        });
    </script>
@endpush
</div>