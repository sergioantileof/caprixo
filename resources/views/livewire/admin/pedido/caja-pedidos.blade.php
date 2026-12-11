<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / <span>Caja</span></p>
            <h1>Caja registradora</h1>
            @if($metodoBusqueda === 'codigo')
                <p>Escanea el código de barras de cada producto para registrar la venta.</p>
            @elseif($metodoBusqueda === 'nombre')
                <p>Ingresa el nombre de cada producto para registrar la venta.</p>
            @endif            
        </div>
        <div class="d-flex gap-2 align-items-center">
            @if($metodoBusqueda === 'codigo')
                <button type="button" class="btn btn-success" wire:click="cambiarModoBusqueda('nombre')">Buscar por Producto</button>
            @elseif($metodoBusqueda === 'nombre')
                <button type="button" class="btn btn-success" wire:click="cambiarModoBusqueda('codigo')">Buscar por Código</button>
            @endif
            <button type="button" class="btn btn-primary" wire:click="resumenVentasFecha">Resumen de Ventas</button>
            <button type="button" class="btn btn-primary" wire:click="detalleVentasFecha">Detalle de Ventas</button>
        </div>
    </div>

    @livewire('admin.caja.panel-caja')

    @if($cajaId || $tipoRegistro !== 'C')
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
                    <h2>Detalle de la venta</h2>
                    <span class="small" id="posContadorItems" style="color:#849486;">{{$totalProductos}} productos</span>
                </div>
                <div id="posTicketBody">
                    @if( ($cartCaja->count() > 0 ) )
                        @foreach($cartCaja as $c => $producto)
                            <div class="pos-ticket-row" data-idx="${idx}">
                                <img src="{{ $producto['imagen'] }}" alt="{{ $producto['subtitulo'] }}">
                                <div>
                                    <div class="cell-main">
                                        {{ $producto['subtitulo'] }} ({{ $producto['stock'] }})
                                    </div>
                                    <div class="cell-sub">
                                        ${{number_format($producto['total'], 0, ',', '.')}} c/u
                                        @if($producto['subtotal'] !== $producto['total'])
                                            <br>
                                            <span class="text-decoration-line-through text-danger">
                                                ${{number_format($producto['subtotal'], 0, ',', '.')}}  c/u
                                            </span>
                                        @endif
                                        <br>
                                        @if(!empty($producto['factor']) && !empty($producto['tasa']) && !empty($producto['descuento']))
                                            ${{number_format($producto['descuento'], 0, ',', '.')}} aplicado
                                            <br>
                                                Factor: {{ $producto['factor'] }}
                                            <br>
                                                Tasa: {{ $producto['tasa'] }}
                                            <br>
                                                Descuento: {{ $producto['descuento'] }}
                                            <br>
                                        @endif
                                    </div>
                                </div>
                                <div class="qty-control">
                                    @if($producto['tipo_venta'] === 'unidad')

                                        <button type="button"
                                            wire:click="modificarCantidad({{$producto['subproductoId']}}, 'disminuir')">&minus;</button>
                                        <span class="qty-val">
                                            {{-- {{ $producto['cantidad'] }} --}}
                                            <input type="number" min="1" max="100000" class="form-control" placeholder="Ej: 2000" wire:model.live="cartCaja.{{$c}}.cantidad" wire:keydown.enter="modificarCantidadPrecio({{$producto['subproductoId']}})">
                                        </span>
                                        <button type="button" wire:click="modificarCantidad({{$producto['subproductoId']}}, 'aumentar')">&plus;</button>
                                    
                                    @elseif($producto['tipo_venta'] === 'precio')

                                        <input type="number" min="1" max="100000" class="form-control" placeholder="Ej: 2000" wire:model.live="cartCaja.{{$c}}.precio" wire:keydown.enter="modificarPrecio({{$producto['subproductoId']}})">

                                    @endif
                                </div>
                                <div class="cell-main" style="min-width:76px;text-align:right;">
                                    ${{number_format($producto['total'], 0, ',', '.')}}
                                </div>
                                <span></span>
                                <button type="button" class="icon-btn delete" wire:click="eliminarProducto({{$producto['subproductoId']}})">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 6h18" />
                                        <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                                    </svg>
                                </button>
                            </div>
                        @endforeach
                    @endempty

                    
                    @if( ($cartCaja->count() === 0) && empty($productos) )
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
                                        {{App\Services\TextosService::generaTitulo($producto->producto->subcategoria->categoria->titulo, $producto->producto->subcategoria->titulo, $producto->producto->titulo, $producto->subtitulo)}} ({{$producto->cantidad}})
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
                <h2 class="h6 mb-3">Fecha de Venta</h2>
                <div class="d-flex gap-2 mb-3">
                    <input type="date" class="form-control" wire:model.live="fechaVenta">
                </div>                
                <h2 class="h6 mb-3">Tipo Registro</h2>
                <div class="d-flex gap-2 mb-3">
                    <select class="form-select" wire:model.live="tipoRegistro">
                        <option value="C">Compra</option>
                        <option value="P">Pedido</option>
                    </select>
                </div>
                <h2 class="h6 mb-3">Tipo de Entrega</h2>
                <div class="d-flex gap-2 mb-3">
                    <select class="form-select" wire:model.live="tipoEntrega">
                        <option value="">Elegir...</option>
                        <option value="domicilio">Domicilio</option>
                        <option value="retiro">Retiro en Tienda</option>
                        <option value="presencial">Presencial</option>
                    </select>
                </div>
                <h2 class="h6 mb-3">Cliente</h2>
                <div class="d-flex gap-2 mb-3" wire:ignore>
                    <select class="form-select" id="clienteId" wire:model="clienteId">
                        <option value="">Elegir cliente</option>
                        @foreach($users as $user)
                            <option value="{{$user->id}}">{{ucwords($user->name)}} {{ucwords($user->lastname)}}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalCliente">Nuevo</button>
                </div>

                <h2 class="h6 mb-3">Descuento</h2>
                <div class="pos-discount-tabs">
                    <button type="button" class="@if($factorDescuento === 'porcentaje') active @endif" wire:click="asignaMetodoDescuento('porcentaje')">% Porcentual</button>
                    <button type="button" class="@if($factorDescuento === 'monto') active @endif" wire:click="asignaMetodoDescuento('monto')">Monto fijo</button>
                    <button type="button" class="@if($factorDescuento === 'codigo') active @endif" wire:click="asignaMetodoDescuento('codigo')">Código</button>
                </div>
                <div id="posDescuentoPorcentaje" class="d-flex gap-2">
                    @if($factorDescuento === 'porcentaje')
                        <input type="number" min="0" max="60" class="form-control" placeholder="Ej: 10" wire:model="valorDescuento" wire:keydown.enter="aplicarDescuento">
                    @elseif($factorDescuento === 'monto')
                        <input type="number" min="1" max="10000" class="form-control" placeholder="Ej: 2000" wire:model="valorDescuento" wire:keydown.enter="aplicarDescuento">
                    @elseif($factorDescuento === 'codigo')
                        <input type="text" class="form-control" placeholder="Ej: PROMO100" wire:model="valorDescuento" wire:keydown.enter="aplicarDescuento">
                    @endif
                    <button type="button" class="btn-outline-verde" style="white-space:nowrap;" wire:click="aplicarDescuento">Aplicar</button>
                    <button type="button" class="btn-outline-rojo" style="white-space:nowrap;" wire:click="eliminarDescuento">Borrar</button>
                </div>
                <div class="pos-discount-applied" id="posDescuentoAplicado">
                    <span id="posDescuentoAplicadoTexto"></span>
                    <button type="button" id="posQuitarDescuento" aria-label="Quitar descuento">&times;</button>
                </div>

                <div class="repulgue my-3" style="--repulgue-color: var(--crema-2);"></div>

                <div class="pos-totales">
                    <div class="row-line"><span>Subtotal</span><span id="posSubtotal">${{ number_format($subtotal, 0, ',', '.') }}</span></div>
                    <div class="row-line row-descuento" id="posFilaDescuento"><span>Descuento</span><span id="posDescuentoValor">-${{ number_format($totalDescuento, 0, ',', '.') }}</span></div>
                    <div class="row-total"><span>Total</span><span class="amount" id="posTotal">${{ number_format($total, 0, ',', '.') }}</span></div>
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

                @if($medioPago === 'efectivo')
                    <div id="posEfectivoBloque">
                        <label class="form-label small fw-bold" for="montoRecibido">Monto Recibido</label>
                        <input type="number" min="0" step="100" class="form-control mb-2" placeholder="0" wire:keydown.enter="calcularVuelto" wire:model="montoRecibido">
                        <div class="d-flex justify-content-between small mb-3" style="color:#4a5a4f;">
                            <span>Vuelto</span><span class="fw-bold" id="posVuelto">${{number_format($vuelto, 0, ',', '.')}}</span>
                        </div>
                    </div>
                @elseif($medioPago === 'credito' || $medioPago === 'debito')
                    <div id="posEfectivoBloque">
                        <label class="form-label small fw-bold" for="codigoAutorizacion">Ingresa el Código de Autorización</label>
                        <input type="text" class="form-control mb-2" placeholder="0000000" wire:model="codigoAutorizacion" wire:keydown.enter="agregarCompra">
                    </div>
                @endif

                <button type="button" class="pos-cobrar-btn" wire:click="agregarCompra" @if($cartCaja->sum("total") === 0) disabled @endif>
                    Ingresar @if($tipoRegistro === 'C') Venta @else Pedido @endif
                </button>
                <button type="button" class="btn-outline-verde w-100 mt-2" wire:click="resetearCompra">
                    Cancelar Venta
                </button>

                <p class="pos-numpad-hint mt-3 mb-0">Tras cobrar, el lector queda listo automáticamente para la siguiente venta.</p>
            </div>
        </div>
    </div>
    @else
    <div class="admin-panel text-center py-5">
        <h5 class="mb-1">Abre tu caja para empezar a vender</h5>
        <p class="text-muted mb-0">Declara el efectivo inicial en el panel de caja de arriba y podrás registrar ventas.</p>
    </div>
    @endif

    <!-- =============== MODAL: AGREGAR NUEVO CLIENTE =============== -->
    <div wire:ignore.self class="modal fade admin-modal" id="modalCliente" tabindex="-1" aria-hidden="true">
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
    </div>

    <!-- =============== MODAL: AGREGAR NUEVO CLIENTE =============== -->
    <div wire:ignore.self class="modal fade admin-modal" id="modalResumenVentasFecha" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalResumenVentasFechaTitulo">
                        Resumen de Ventas
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12 my-2">
                            <h5>Resumen de Ventas</h5>
                        </div>
                        <div class="col-12 my-2">
                            @empty(!$resumenVentas)
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>Estado</th>
                                            <th>Medio de Pago</th>
                                            <th>Cantidad Pedidos</th>
                                            <th>Total Productos</th>
                                            <th>Subtotal</th>
                                            <th>Descuentos</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($resumenVentas as $resumenVenta)
                                        <tr>
                                            <td>{{ucwords($resumenVenta->estado->titulo)}}</td>
                                            <td>{{ucwords($resumenVenta->medio_pago)}}</td>
                                            <td>{{$resumenVenta->cantidad_pedidos}}</td>
                                            <td>{{$resumenVenta->total_productos}}</td>
                                            <td>{{number_format($resumenVenta->subtotal_ventas, 0, ',', '.')}}</td>
                                            <td>{{number_format($resumenVenta->total_descuentos, 0, ',', '.')}}</td>
                                            <td>{{number_format($resumenVenta->total_ventas, 0, ',', '.')}}</td>
                                        </tr>
                                    @endforeach
                                        <tr>
                                            <td colspan="2">Totales:</td>
                                            <td>{{$resumenVentas->sum('cantidad_pedidos')}}</td>
                                            <td>{{$resumenVentas->sum('total_productos')}}</td>
                                            <td>{{number_format($resumenVentas->sum('subtotal_ventas'), 0, ',', '.')}}</td>
                                            <td>{{number_format($resumenVentas->sum('total_descuentos'), 0, ',', '.')}}</td>
                                            <td>{{number_format($resumenVentas->sum('total_ventas'), 0, ',', '.')}}</td>
                                        </tr>                                
                                    </tbody>
                                </table>
                            @endempty
                        </div>
                    </div>

                    <div class="row my-4">
                        <div class="col-12 my-2">
                            <h5>Resumen de Recaudación</h5>
                        </div>
                        <div class="col-12 my-2">
                            @empty(!$resumenRecaudaciones)
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>Estado</th>
                                            <th>Medio de Pago</th>
                                            <th>Cantidad Pagos</th>
                                            <th>Total Pagos</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($resumenRecaudaciones as $resumenRecaudacion)
                                        <tr>
                                            <td>{{ucwords($resumenRecaudacion->estado->titulo)}}</td>
                                            <td>{{ucwords($resumenRecaudacion->medio_pago)}}</td>
                                            <td>{{number_format($resumenRecaudacion->cantidad_pagos, 0, ',', '.')}}</td>
                                            <td>{{number_format($resumenRecaudacion->total_pagos, 0, ',', '.')}}</td>
                                        </tr>
                                    @endforeach
                                        <tr>
                                            <td colspan="2">Totales:</td>
                                            <td>{{number_format($resumenRecaudaciones->sum('cantidad_pagos'), 0, ',', '.')}}</td>
                                            <td>{{number_format($resumenRecaudaciones->sum('total_pagos'), 0, ',', '.')}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            @endempty
                        </div>
                    </div>                    
                </div>
            </div>
        </div>
    </div>

    <!-- =============== MODAL: AGREGAR NUEVO CLIENTE =============== -->
    <div wire:ignore.self class="modal fade admin-modal" id="modalDetalleVentasFecha" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalDetalleVentasFechaTitulo">
                        Detalle de Ventas
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12 my-2">
                            @empty(!$resumenDetallesVentas)
                                <div class="col-md-12">
                                    <table class="admin-table">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Fecha</th>
                                                <th>Medio Pago</th>
                                                <th>Subtotal</th>
                                                <th>Descuentos</th>
                                                <th>Total</th>
                                                <th>Productos</th>
                                                <th>Estado</th>
                                                <th>Cliente</th>
                                                <th>Usuario</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($resumenDetallesVentas as $resumenDetalleVenta)
                                            <tr>
                                                <td><a href="javascript:void(0)" onclick="fnShowRow({{$resumenDetalleVenta->id}})">{{$resumenDetalleVenta->id}}</a></td>
                                                <td>{{ucwords($resumenDetalleVenta->medio_pago)}}</td>
                                                <td>{{$resumenDetalleVenta->created_at}}</td>
                                                <td>{{number_format($resumenDetalleVenta->subtotal, 0, ',', '.')}}</td>
                                                <td>{{number_format($resumenDetalleVenta->descuentos, 0, ',', '.')}}</td>
                                                <td>{{number_format($resumenDetalleVenta->total, 0, ',', '.')}}</td>
                                                <td>{{number_format($resumenDetalleVenta->pedidoProductos->count(), 0, ',', '.')}}</td>
                                                <td>{{ucwords($resumenDetalleVenta->estado->titulo)}}</td>
                                                <td>{{(!empty($resumenDetalleVenta->cliente->name)) ? ucwords($resumenDetalleVenta->cliente->name) : ''}} {{(!empty($resumenDetalleVenta->cliente->lastname)) ? ucwords($resumenDetalleVenta->cliente->lastname) : ''}}</td>
                                                <td>{{ucwords($resumenDetalleVenta->user->name) ?? ''}} {{ucwords($resumenDetalleVenta->user->lastname) ?? ''}}</td>
                                            </tr>
                                            <tr class="d-none" id="fila-{{$resumenDetalleVenta->id}}">
                                                <td colspan="10">
                                                    <table class="admin-table">
                                                        <thead>
                                                            <tr>
                                                                <th>ID</th>
                                                                <th>Producto</th>
                                                                <th>Subtotal</th>
                                                                <th>Descuento</th>
                                                                <th>Total</th>
                                                                <th>Cantidad</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($resumenDetalleVenta->pedidoProductos as $pedidoProducto)
                                                                <tr>
                                                                    <td>{{$pedidoProducto->id}}</td>
                                                                    <td>{{App\Services\TextosService::generaTitulo($pedidoProducto->subproducto->producto->subcategoria->categoria->titulo ?? NULL, $pedidoProducto->subproducto->producto->subcategoria->titulo ?? NULL, $pedidoProducto->subproducto->producto->titulo ?? NULL, $pedidoProducto->subproducto->subtitulo ?? NULL)}}</td>
                                                                    <td>{{$pedidoProducto->subtotal}}</td>
                                                                    <td>{{$pedidoProducto->descuento}}</td>
                                                                    <td>{{$pedidoProducto->total}}</td>
                                                                    <td>{{$pedidoProducto->cantidad}}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </td>
                                        @endforeach
                                            <tr>
                                                <td colspan="3">Totales:</td>
                                                <td>{{number_format($resumenDetallesVentas->sum('subtotal'), 0, ',', '.')}}</td>
                                                <td>{{number_format($resumenDetallesVentas->sum('descuentos'), 0, ',', '.')}}</td>
                                                <td>{{number_format($resumenDetallesVentas->sum('total'), 0, ',', '.')}}</td>
                                                <td>&nbsp;</td>
                                                <td>&nbsp;</td>
                                                <td>&nbsp;</td>
                                                <td>&nbsp;</td>
                                            </tr>                                        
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
@push('js')
    <script>
        function fnShowRow(id)
        {
            const fila = document.querySelector("#fila-"+id);
            if (fila.classList.contains('d-none')) {
                //Eliminar una sola clase
                fila.classList.remove("d-none");
            } else {
                fila.classList.add("d-none");
            }
        }
    </script>
@endpush
</div>