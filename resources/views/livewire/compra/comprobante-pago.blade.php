<div>
    <section class="section-tight">
        <div class="container-xl" style="max-width: 760px;">

            @if(($pago->codigo_respuesta === "0" && $pago->medio_pago === "webpay") || $pago->medio_pago === "transferencia")

                <!-- =============== ESTADO: ÉXITO =============== -->
                <div id="estadoExito">
                    <div class="text-center mb-4">
                        <div class="result-icon-circle exito">
                            <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12" />
                            </svg>
                        </div>
                        <h1 class="h3 mb-2">
                            ¡Tu pago fue exitoso!
                        </h1>
                        <p class="section-sub mx-auto mb-0">
                            Gracias por tu compra. Enviamos la confirmación a tu correo y ya empezamos a preparar tu pedido.
                        </p>
                    </div>

                    <div class="receipt-card mb-4" id="comprobante">
                        <div class="receipt-header">
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{asset('assets/img/logo_caprixo.svg')}}" alt="Logo Caprixo" style="width:34px;height:34px;">
                                <span class="fw-bold"
                                    style="font-family: var(--font-display); font-size:1.1rem;">Caprixo</span>
                            </div>
                            <div class="text-end">
                                <div class="small" style="color:#b9c9bd;">Comprobante de Pago</div>
                                <div class="fw-bold" id="rpNumeroOrden">CX-{{Str::padLeft($pago->id, 6, "0")}}</div>
                            </div>
                        </div>

                        <div class="p-4">
                            <div class="row g-4 mb-2">
                                @if($pago->medio_pago === "transferencia")
                                    <div class="col-sm-12">
                                        <div>
                                            <span class="text-danger" style="font-size:.9rem;">
                                                Recuerda enviar el comprobante de transferencia al correo <strong>contacto@caprixo.cl</strong> para que tu pedido inicie la preparación
                                            </span>
                                        </div>
                                    </div>
                                @endif
                                <div class="col-sm-6">
                                    <p class="small text-uppercase fw-bold mb-2" style="color:var(--dorado); letter-spacing:.05em; font-size:.7rem;">
                                        Detalle de la Transacción
                                    </p>
                                    <div class="receipt-row">
                                        <span class="value" id="rpCuotas">{{ucwords($pago->estado->titulo)}}</span>
                                    </div>
                                    
                                    <div class="receipt-row">
                                        <span class="label">N° de orden</span>
                                        <span class="value" id="rpOrdenA">CX-{{Str::padLeft($pago->id, 6, "0")}}</span>
                                    </div>
                                    <div class="receipt-row">
                                        <span class="label">Fecha y hora</span>
                                        <span class="value" id="rpFecha">{{$pago->fecha_autorizacion}}</span>
                                    </div>
                                    <div class="receipt-row">
                                        <span class="label">Medio de pago</span>
                                        <span class="value">{{ucwords($pedido->medio_pago)}}</span>
                                    </div>
                                    <div class="receipt-row">
                                        <span class="label">Tarjeta</span>
                                        <span class="value" id="rpTarjeta">{{$pago->tarjeta}}</span>
                                    </div>
                                    <div class="receipt-row">
                                        <span class="label">Código de autorización</span>
                                        <span class="value" id="rpAutorizacion">{{$pago->codigo_autorizacion}}</span>
                                    </div>
                                    <div class="receipt-row">
                                        <span class="label">Estado</span>
                                        <span class="value" id="rpCuotas">{{ucwords($pago->estado->titulo)}}</span>
                                    </div>                                
                                </div>
                                <div class="col-sm-6">
                                    <p class="small text-uppercase fw-bold mb-2" style="color:var(--dorado); letter-spacing:.05em; font-size:.7rem;">Despacho</p>
                                    <div class="receipt-row">
                                        <span class="label">Cliente</span>
                                        <span class="value" id="rpCliente">{{ucwords($pedido->user->name)}} {{ucwords($pedido->user->lastname)}}</span>
                                    </div>
                                    <div class="receipt-row">
                                        <span class="label">Tipo</span>
                                        <span class="value" id="rpTipoEntrega">{{ucwords($pedido->tipo_entrega)}}</span>
                                    </div>
                                    <div class="receipt-row">
                                        <span class="label">Dirección</span>
                                        <span class="value" id="rpDireccion">
                                            @empty(!$pedido->user->direcciones)
                                                {{ucwords($pedido->user->direcciones[0]->calle)}}
                                            @endempty
                                        </span>
                                    </div>
                                    <div class="receipt-row">
                                        <span class="label">Comuna</span>
                                        <span class="value" id="rpDireccion">
                                            @empty(!$pedido->user->direcciones)
                                                {{ucwords($pedido->user->direcciones[0]->comuna)}}, {{ucwords($pedido->user->direcciones[0]->ciudad)}}
                                            @endempty
                                        </span>
                                    </div>
                                    <div class="receipt-row">
                                        <span class="label">Contacto</span>
                                        <span class="value" id="rpContacto">{{ucwords($pedido->user->name)}} {{ucwords($pedido->user->lastname)}}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="repulgue my-3" style="--repulgue-color: var(--crema-2);"></div>
                            <p class="small text-uppercase fw-bold mb-2" style="color:var(--dorado); letter-spacing:.05em; font-size:.7rem;">
                                Productos
                            </p>
                            <div id="rpItems">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th colspan="2" class="text-center">Producto</th>
                                            <th>Precio</th>
                                            <th>Cantidad</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pedido->pedidoProductos as $product)
                                            <tr>
                                                <td><img src="{{$product->subproducto->imagen}}" style="grid-area: img;" height="90"></td>
                                                <td>{{ucwords($product->subproducto->titulo)}} {{ucwords($product->subproducto->producto->titulo)}}</td>
                                                <td>${{number_format($product->precio, 0, ',', '.')}}</td>
                                                <td>{{$product->cantidad}}</td>
                                                <td>${{number_format($product->total, 0, ',', '.')}}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>    
                                </table>  
                            </div>

                            <div class="d-flex justify-content-end mt-3">
                                <div style="min-width: 220px;">
                                    <div class="receipt-row">
                                        <span class="label">Subtotal</span>
                                        <span class="value" id="rpSubtotal">${{number_format($pedido->subtotal, 0, ',', '.')}}</span>
                                    </div>
                                    <div class="receipt-row">
                                        <span class="label">Envío</span>
                                        <span class="value" id="rpEnvio">$0</span>
                                    </div>
                                    <div class="receipt-row" style="border-bottom:none;">
                                        <span class="label fw-bold" style="color:var(--verde-oscuro);">Total pagado</span>
                                        <span class="value text-rojo" style="font-size:1.15rem;" id="rpTotal">${{number_format($pedido->total, 0, ',', '.')}}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-3 justify-content-center no-print">
                        <button type="button" id="btnDescargarComprobante" class="btn-rojo px-4 py-2">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px;margin-right:6px;">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                <polyline points="7 10 12 15 17 10" />
                                <line x1="12" y1="15" x2="12" y2="3" />
                            </svg>
                            Descargar comprobante (PDF)
                        </button>
                        <a href="{{route('productos')}}" wire:navigate class="btn-outline-verde px-4 py-2">Seguir comprando</a>
                    </div>
                    <p class="small text-center mt-3 no-print" style="color:#849486;">
                        El comprobante también quedó guardado en tu correo.
                    </p>
                </div>

            @elseif($pago->codigo_respuesta !== "0" && $pago->medio_pago === "webpay")   

                <!-- =============== ESTADO: RECHAZADO =============== -->
                <div id="estadoRechazado">
                    <div class="text-center mb-4">
                        <div class="result-icon-circle rechazado">
                            <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="18" y1="6" x2="6" y2="18" />
                                <line x1="6" y1="6" x2="18" y2="18" />
                            </svg>
                        </div>
                        <h1 class="h3 mb-2">Tu pago no pudo ser procesado</h1>
                        <p class="section-sub mx-auto mb-0" id="rpMotivoRechazo">La transacción fue rechazada por el
                            emisor de tu tarjeta. No se realizó ningún cargo.</p>
                    </div>

                    <div class="info-card mb-4">
                        <div class="receipt-row">
                            <span class="label">N° de Pedido</span>
                            <span class="value" id="rpOrdenRechazo">CX-{{Str::padLeft($pago->id, 6, "0")}}</span>
                        </div>
                        <div class="receipt-row">
                            <span class="label">Fecha y hora</span>
                            <span class="value" id="rpFechaRechazo">{{$pago->created_at}}</span>
                        </div>
                        <div class="receipt-row" style="border-bottom:none;">
                            <span class="label">Monto</span>
                            <span class="value" id="rpTotalRechazo">${{number_format($pedido->total, 0, ',', '.')}}</span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-3 justify-content-center">
                        <a href="checkout.html" class="btn-rojo px-4 py-2">Reintentar pago</a>
                        <a href="{{route('contacto')}}" wire:navigate class="btn-outline-verde px-4 py-2">Contactar a soporte</a>
                    </div>
                    <p class="small text-center mt-3" style="color:#849486;">
                        Los productos siguen disponibles. Prueba con otra tarjeta o usa transferencia electrónica.
                    </p>
                </div>

            @endif

        </div>
    </section>
</div>
