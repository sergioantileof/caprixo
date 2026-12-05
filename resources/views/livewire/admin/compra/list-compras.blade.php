<div>
    <div class="admin-page-head">
      <div>
        <p class="admin-breadcrumb">Admin Caprixo / <span>Compras</span></p>
        <h1>Compras</h1>
        <p>Visualiza, filtra y gestiona el estado de las compras de Caprixo.</p>
      </div>
      @php($porRevisar = \App\Models\FacturaCarga::where('estado', 'por_revisar')->count())
      <div class="d-flex flex-wrap gap-2 align-items-center">
        <a class="btn btn-outline-secondary position-relative" href="{{ route('compras.facturas') }}">
            Facturas pre-cargadas
            @if($porRevisar > 0)<span class="badge text-bg-danger ms-1">{{ $porRevisar }}</span>@endif
        </a>
        <a class="btn-caprixo px-3 py-2" style="text-decoration:none;" href="{{ route('compras.facturas.subir') }}">Subir factura</a>
      </div>
    </div>

    <div class="admin-panel">
        <div class="admin-toolbar">
            <div class="admin-toolbar-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"/>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input type="search" class="form-control" wire:model.live.debounce.400ms="proveedorNombre" placeholder="Proveedor o RUT...">
            </div>
            <div class="admin-toolbar-search">
                <input type="date" class="form-control" wire:model.live="fechaCompraInicio" title="Desde">
            </div>
            <div class="admin-toolbar-search">
                <input type="date" class="form-control" wire:model.live="fechaCompraFin" title="Hasta">
            </div>
            <select class="form-select" wire:model.live="estadoId" style="max-width:200px;">
                <option value="">Todos los estados</option>
                <option value="10">Anulado</option>
                <option value="6">En Despacho</option>
                <option value="5">En Proceso</option>
                <option value="7">Entregado</option>
                <option value="3">Pendiente</option>
                <option value="8">Pagado</option>
                <option value="9">Rechazado</option>
            </select>
            <select class="form-select" wire:model.live="medioPago" style="max-width:190px;">
                <option value="">Todos los medios de pago</option>
                <option value="transferencia">Transferencia</option>
                <option value="efectivo">Efectivo</option>
                <option value="debito">Debito</option>
                <option value="credito">Crédito</option>
            </select>
        </div>

        {{-- ===== Buscador de facturas y productos ===== --}}
        <div class="px-3 pb-3" style="border-bottom:1px solid #e5dfc6;">
            <p class="small text-uppercase fw-bold mb-2" style="color:var(--dorado); letter-spacing:.05em;">Buscar una factura o un producto</p>
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">N° de factura</label>
                    <input type="search" inputmode="numeric" class="form-control form-control-sm" wire:model.live.debounce.400ms="numeroDocumento" placeholder="Ej: 76166">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small mb-0">Producto o materia prima <span class="text-muted">(nombre, varias palabras o código de barras)</span></label>
                    <input type="search" class="form-control form-control-sm" wire:model.live.debounce.400ms="producto" placeholder="Ej: huevo extra, pote 16 oz, manteca...">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">Categoría</label>
                    <select class="form-select form-select-sm" wire:model.live="tipoItem" data-sin-buscar>
                        <option value="">Todas</option><option value="mp">Materia prima</option><option value="sp">Producto (se revende)</option><option value="in">Insumo (para la venta)</option><option value="ma">Maquinaria</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">Documento</label>
                    <select class="form-select form-select-sm" wire:model.live="tipoDoc" data-sin-buscar>
                        <option value="">Todos</option><option value="factura">Factura</option><option value="boleta">Boleta</option>
                        <option value="factura_exenta">Factura exenta</option><option value="voucher">Voucher / comprobante</option><option value="guia_despacho">Guía de despacho</option><option value="nota_credito">Nota de crédito</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">Origen</label>
                    <select class="form-select form-select-sm" wire:model.live="origen" data-sin-buscar>
                        <option value="">Todos</option><option value="factura">Factura cargada (foto/PDF)</option><option value="manual">Ingreso manual</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">Total desde</label>
                    <input type="number" min="0" class="form-control form-control-sm" wire:model.live.debounce.500ms="montoMin" placeholder="$">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">Total hasta</label>
                    <input type="number" min="0" class="form-control form-control-sm" wire:model.live.debounce.500ms="montoMax" placeholder="$">
                </div>
                <div class="col-12 col-md-8 d-flex flex-wrap gap-2 justify-content-md-end">
                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="limpiarFiltros">Limpiar y buscar en todas</button>
                    <button type="button" class="btn-caprixo px-3 py-1" wire:click="exportar" wire:loading.attr="disabled" wire:target="exportar" @disabled($compras->total() === 0)>
                        <span wire:loading.remove wire:target="exportar">Exportar a Excel</span><span wire:loading wire:target="exportar">Generando…</span>
                    </button>
                </div>
            </div>
            <p class="small mt-2 mb-0" style="color:#849486;">
                <strong>{{ number_format($resumen['compras'], 0, ',', '.') }}</strong> compra(s) · neto <strong>${{ number_format($resumen['neto'], 0, ',', '.') }}</strong> · total <strong>${{ number_format($resumen['total'], 0, ',', '.') }}</strong>
                @if(!empty($estadoId)) · filtrando por estado (elige «Todos los estados» para buscar en todo)@endif
            </p>
            @if($pendientes->count())
                <div class="alert alert-warning py-2 mt-2 mb-0 small">
                    Hay {{ $pendientes->count() }} factura(s) con ese número que aún <strong>no están aprobadas</strong> (no cuentan como compra):
                    @foreach($pendientes as $pc)
                        <a href="{{ route('compras.facturas.revisar', $pc->id) }}">Carga #{{ $pc->id }}</a> ({{ \App\Models\FacturaCarga::ESTADOS[$pc->estado] ?? $pc->estado }}){{ !$loop->last ? ',' : '' }}
                    @endforeach
                </div>
            @endif
        </div>

        @if($compras->isEmpty())
            <div class="text-center py-5">
                <p class="fw-bold mb-1" style="color:var(--verde-oscuro);">No se encontraron compras</p>
                <p class="small mb-0" style="color:#849486;">Ajusta los filtros o usa «Limpiar y buscar en todas». Si buscas una factura recién subida, revisa también las <a href="{{ route('compras.facturas') }}">facturas pre-cargadas</a>.</p>
            </div>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>N° orden</th>
                            <th>Proveedor</th>
                            <th>Documento</th>
                            <th>Fecha</th>
                            <th>Medio de pago</th>
                            <th>Estado</th>
                            <th>Neto</th>
                            <th>IVA</th>
                            <th>Total</th>
                            @if($buscaProducto)<th>Productos que coinciden</th>@endif
                            <th>Usuario</th>
                            <th style="text-align:right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($compras as $compra)
                        <tr>
                            <td class="cell-main">
                                CX-{{Str::padLeft($compra->id, 6, "0")}}
                            </td>
                            <td>
                                @empty(!$compra->proveedor)
                                    {{ucwords($compra->proveedor->titulo)}}
                                    <div class="cell-sub">
                                        {{$compra->proveedor->rut}}-{{ucwords($compra->proveedor->dv)}}
                                    </div>
                                @endempty
                            </td>
                            <td>
                                {{ucwords($compra->numero_documento)}}
                                <div class="cell-sub">
                                    {{ucwords($compra->tipo_documento)}}
                                </div>                                
                            </td>                            
                            <td class="cell-sub">
                                {{$compra->created_at->format('d-m-Y')}}
                            </td>
                            <td>
                                {{ucwords($compra->medio_pago)}}
                            </td>
                            <td>
                                <span class="badge-estado {{$compra->estado->id}}">
                                    {{ucwords($compra->estado->titulo)}}
                                </span>
                            </td>
                            <td class="cell-main">
                                {{number_format($compra->neto, 0, ',', '.')}}
                            </td>
                            <td class="cell-main">
                                {{number_format($compra->iva, 0, ',', '.')}}
                            </td>
                            <td class="cell-main">
                                {{number_format($compra->total, 0, ',', '.')}}
                            </td>
                            @if($buscaProducto)
                                <td style="min-width:240px;">
                                    @foreach($compra->productos as $l)
                                        <div class="small">{{ $l->nombreItem() }} <span class="text-muted">· {{ rtrim(rtrim(number_format((float) $l->cantidad, 3, ',', '.'), '0'), ',') }} × ${{ number_format((int) $l->neto, 0, ',', '.') }}</span></div>
                                    @endforeach
                                </td>
                            @endif
                            <td class="cell-main">
                                {{$compra->user->usuario}}
                            </td>
                            <td>
                                <div class="row-actions justify-content-end">
                                    @if($compra->factura_carga_id)
                                        <a class="icon-btn view" title="Ver factura original" target="_blank" href="{{ route('compras.facturas.archivo', $compra->factura_carga_id) }}">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                        </a>
                                    @endif
                                    <button type="button" class="icon-btn view" wire:click="verPedidoDetalle({{$compra->id}})">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="admin-table-wrap mt-3">
                @if(!empty($compras->hasPages()))
                    {{$compras->links()}}
                @endif
            </div>
        @endif
    </div>


    <!-- =============== MODAL: VISUALIZAR PEDIDO =============== -->    
    <div wire:ignore.self class="modal fade admin-modal" id="modalPedidoProductos" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalPedidoProductosTitulo">
                        Detalle de Pedido
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="p-4">
                        <div class="mb-4">
                            <label class="form-label small fw-bold">Estado del pedido</label>
                            <select class="form-select" wire:model="pedidoEstadoId">
                                <option value="4">Recibido</option>
                                <option value="5">En Proceso</option>
                                <option value="6">En Despacho</option>
                                <option value="7">Entregado</option>
                                <option value="8">Pagado</option>
                                <option value="9">Rechazado</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-bold">Medio de Pago</label>
                            <select class="form-select" wire:model="pedidoMedioPago">
                                <option value="">Elegir...</option>
                                <option value="credito">Crédito</option>
                                <option value="debito">Débito</option>
                                <option value="efectivo">Efectivo</option>
                                <option value="transferencia">Transferencia</option>
                                <option value="webpay">Webpay</option>
                            </select>
                        </div>
                        <div class="repulgue my-2" style="--repulgue-color: var(--crema-2);"></div>

                        <p class="small text-uppercase fw-bold mb-2" style="color:var(--dorado); letter-spacing:.05em; font-size:.7rem;">Cliente</p>
                        
                        @empty(!$pedidoEncabezado)

                            <div class="receipt-row">
                                <span class="label">Orden</span>
                                <span class="value">CX-{{Str::padLeft($pedidoEncabezado->id, 6, "0")}}</span>
                            </div>
                            <div class="receipt-row">
                                <span class="label">Nombre</span>
                                <span class="value">{{ucwords($pedidoEncabezado->user->name)}} {{ucwords($pedidoEncabezado->user->lastname)}}</span>
                            </div>
                            <div class="receipt-row">
                                <span class="label">Correo</span>
                                <span class="value">{{$pedidoEncabezado->user->email}}</span>
                            </div>
                            <div class="receipt-row">
                                <span class="label">Teléfono</span>
                                <span class="value" id="detTelefono">--</span>
                            </div>

                            <p class="small text-uppercase fw-bold mb-2 mt-3" style="color:var(--dorado); letter-spacing:.05em; font-size:.7rem;">Despacho</p>

                            <div class="receipt-row">
                                <span class="label">Tipo</span>
                                <span class="value">
                                    {{ucwords($pedidoEncabezado->tipo_entrega)}}
                                </span>
                            </div>
                            <div class="receipt-row">
                                <span class="label">Dirección</span>
                                <span class="value">--</span>
                            </div>

                            <p class="small text-uppercase fw-bold mb-2 mt-3" style="color:var(--dorado); letter-spacing:.05em; font-size:.7rem;">Pago</p>

                            <div class="receipt-row">
                                <span class="label">Medio de pago</span>
                                <span class="value">
                                    {{ucwords($pedidoEncabezado->medio_pago)}}
                                </span>
                            </div>
                            <div class="receipt-row">
                                <span class="label">Fecha</span>
                                <span class="value" id="detFecha">--</span>
                            </div>

                        @endempty

                        <div class="repulgue my-3" style="--repulgue-color: var(--crema-2);"></div>

                        <p class="small text-uppercase fw-bold mb-2" style="color:var(--dorado); letter-spacing:.05em; font-size:.7rem;">Productos</p>

                        <div>
                            @empty(!$pedidoProductos)
                                @foreach($pedidoProductos as $pedidoProducto)
                                    <div class="receipt-table-row" style="grid-template-columns:1fr auto auto;">
                                        <span>
                                            {{ ucwords($pedidoProducto->nombreItem()) }}
                                            @if($pedidoProducto->materia_prima_id)<span class="cell-sub d-block">Materia prima</span>@endif
                                        </span>
                                        <span>
                                            {{ rtrim(rtrim(number_format($pedidoProducto->cantidad, 3, ',', '.'), '0'), ',') }} x ${{ number_format($pedidoProducto->precio_unitario_neto ?? $pedidoProducto->precio_unitario, 0, ',', '.') }} neto
                                        </span>
                                        <span class="fw-bold">
                                            ${{number_format($pedidoProducto->total, 0, ',', '.')}}
                                        </span>
                                    </div>
                                @endforeach
                            @endempty
                        </div>

                        <div class="cart-summary px-0 pt-3">
                            @empty(!$pedidoProductos)
                                <div class="row-line">
                                    <span>Subtotal</span>
                                    <span id="detSubtotal">${{number_format($this->subtotalPedido, 0, ',', '.')}}</span>
                                </div>
                                <div class="row-line">
                                    <span>Envío</span>
                                    <span id="detEnvio">$0</span>
                                </div>
                                <div class="row-total">
                                    <span>Total</span>
                                    <span id="detTotal">${{number_format($this->totalPedido, 0, ',', '.')}}</span>
                                </div>
                            @endempty
                        </div>

                        <button type="button" class="btn-caprixo w-100 py-2 mt-2" wire:click="actualizarPedidoEstado">Guardar Cambios</button>
                    </div>
                </div>        
            </div>
        </div>
    </div>

    <!-- =============== MODAL: AGREGAR PEDIDO =============== -->
    <div wire:ignore.self class="modal fade admin-modal" id="modalAgregarPedido" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalAgregarPedidoTitulo">
                        Agregar pedido
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit.prevent="crearPedido">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label" for="userId">Cliente *</label>
                                <select class="form-select @error('userId') is-invalid @enderror" wire:model="userId">
                                    <option value="">Elegir...</option>
                                    @foreach($users as $user)
                                        <option value="{{$user->id}}">{{ucwords($user->name)}} {{ucwords($user->lastname)}}</option>
                                    @endforeach
                                </select>
                                @error('userId')
                                    <span class="text-danger">{{$message}}</span>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="fechaVenta">Fecha de Venta *</label>
                                <input type="date" class="form-control @error('fechaVenta') is-invalid @enderror" wire:model="fechaVenta">
                                @error('fechaVenta')
                                    <span class="text-danger">{{$message}}</span>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="medioPago">Medio de Pago *</label>
                                <select class="form-select @error('medioPago') is-invalid @enderror" wire:model="medioPago">
                                    <option value="">Elegir...</option>
                                    <option value="credito">Crédito</option>
                                    <option value="debito">Débito</option>
                                    <option value="efectivo">Efectivo</option>
                                    <option value="transferencia">Transferencia</option>
                                    <option value="webpay">Webpay</option>
                                </select>
                                @error('medioPago')
                                    <span class="text-danger">{{$message}}</span>
                                @enderror
                            </div>  
                            <div class="col-md-4">
                                <label class="form-label" for="tipoEntrega">Tipo de Entrega *</label>
                                <select class="form-select @error('tipoEntrega') is-invalid @enderror" wire:model="tipoEntrega">
                                    <option value="">Elegir...</option>
                                    <option value="domicilio">Domicilio</option>
                                    <option value="retiro">Retiro en Tienda</option>
                                </select>
                                @error('tipoEntrega')
                                    <span class="text-danger">{{$message}}</span>
                                @enderror
                            </div>                                                        
                        </div>
                        <div class="row g-3 mt-3">
                            <div class="admin-table-wrap">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>Producto</th>
                                            <th>Cantidad</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @for($p = 0 ; $p < 5; $p++)
                                        <tr>
                                            <td class="cell-main">
                                                <select class="form-select @error('subproductoId') is-invalid @enderror" wire:model="subproductoIds.{{$p}}">
                                                    <option value="">Elegir...</option>
                                                    @foreach($subcategorias as $subcategoria)
                                                        <optgroup label="{{ucwords($subcategoria->titulo)}}">
                                                            @foreach($subcategoria->productos as $productos)
                                                                @foreach($productos->subproductos as $subproducto)
                                                                    <option value="{{$subproducto->id}}">
                                                                        {{ucwords($subproducto->producto->titulo)}} 
                                                                        {{ucwords($subproducto->subtitulo)}} ({{ucwords(number_format($subproducto->precio, 0, ',', '.'))}})
                                                                    </option>
                                                                @endforeach
                                                            @endforeach
                                                        </optgroup>
                                                    @endforeach
                                                </select>                                            
                                            </td>
                                            <td>
                                                <input type="number" class="form-control @error('cantidad') is-invalid @enderror" wire:model="cantidades.{{$p}}" min="1">
                                            </td>
                                        </tr>
                                        @endfor                                   
                                    </tbody>
                                </table>
                            </div>                                                                                  
                        </div>
                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-caprixo px-4">Guardar Pedido</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>    
</div>
