<div>
    <section class="section-tight pb-0">
        <div class="container-xl">
            <p class="section-eyebrow mb-1">Paso final</p>
            <h1 class="section-title mb-1">Finalizar compra</h1>
            <p class="section-sub mb-0">Revisa tu pedido, indica dónde despachar y elige cómo quieres pagar.</p>
        </div>
    </section>

    @if($totalProductos === 0)

        <!-- =============== CARRO VACÍO =============== -->
        <section id="checkoutVacio" class="section-tight">
            <div class="container-xl">
                <div class="info-card text-center py-5">
                    <div class="cart-empty">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <circle cx="9" cy="21" r="1" />
                            <circle cx="20" cy="21" r="1" />
                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                        </svg>
                        <p class="mb-1 fw-bold">Tu carro está vacío</p>
                        <p class="small mb-4">Agrega productos antes de continuar con el pago.</p>
                        <a href="index.html" class="btn-caprixo">Ir a la tienda</a>
                    </div>
                </div>
            </div>
        </section>

    @elseif($totalProductos > 0)

        <!-- =============== FORMULARIO DE CHECKOUT =============== -->
        <section id="checkoutContenido" class="section-tight pt-4">
            <div class="container-xl">
                <form wire:submit.prevent="procesarPedido">
                    <div class="row g-4">

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Columna principal -->
                        <div class="col-lg-7">
                            <!-- Paso 1: Despacho -->
                            <div class="checkout-card mb-4">
                                <div class="d-flex align-items-center gap-3 mb-4">
                                    <span class="checkout-step-badge">1</span>
                                    <h2 class="h5 mb-0">Datos de despacho ({{$tipoEntrega}})</h2>
                                </div>

                                <div class="d-flex flex-wrap gap-2 mb-4">
                                    <label class="category-pill @if($tipoEntrega === 'domicilio') active @endif" data-entrega="domicilio">
                                        <input type="radio" wire:model.live="tipoEntrega" value="domicilio" class="d-none">
                                        Despacho a domicilio
                                    </label>
                                    <label class="category-pill @if($tipoEntrega === 'retiro') active @endif" data-entrega="retiro">
                                        <input type="radio" wire:model.live="tipoEntrega" value="retiro" class="d-none">
                                        Retiro en tienda
                                    </label>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="nombre" class="form-label">Nombre *</label>
                                        <input type="text" class="form-control @error('nombre') is-invalid @enderror" wire:model="nombre">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="apellido" class="form-label">Apellido *</label>
                                        <input type="text" class="form-control @error('apellido') is-invalid @enderror" wire:model="apellido">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Correo electrónico *</label>
                                        <input type="email" class="form-control @error('email') is-invalid @enderror" wire:model="email">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="celular" class="form-label">Celular *</label>
                                        <input type="tel" class="form-control @error('celular') is-invalid @enderror" wire:model="celular" placeholder="912345678">
                                    </div>
                                </div>

                                @if($tipoEntrega === 'domicilio')

                                    <div class="row g-3 mt-1">
                                        <div class="col-12">
                                            <div class="repulgue my-2" style="--repulgue-color: var(--crema-2);"></div>
                                        </div>
                                        <div class="col-md-12">
                                            <label for="direccionId" class="form-label">Direcciones</label>
                                            <select class="form-select @error('direccionId') is-invalid @enderror" wire:model.live="direccionId">
                                                <option value="" selected>Selecciona una dirección</option>
                                                @if($totalDirecciones > 0)
                                                    @foreach($direcciones as $direccion)
                                                        <option value="{{$direccion->id}}">{{$direccion->calle}} {{$direccion->numero}}, {{$direccion->comuna}}, {{$direccion->ciudad}}</option>
                                                    @endforeach
                                                @endif
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <div class="repulgue my-2" style="--repulgue-color: var(--crema-2);"></div>
                                        </div>
                                        <div class="col-md-7">
                                            <label for="direccion" class="form-label">Dirección *</label>
                                            <input type="text" class="form-control @error('direccion') is-invalid @enderror" wire:model="direccion" placeholder="Calle y número">
                                        </div>
                                        <div class="col-md-2">
                                            <label for="numero" class="form-label">Número</label>
                                            <input type="text" class="form-control @error('numero') is-invalid @enderror" wire:model="numero">
                                        </div>
                                        <div class="col-md-3">
                                            <label for="tipoVivienda" class="form-label">Depto/Casa</label>
                                            <input type="text" class="form-control" wire:model="tipoVivienda">
                                        </div>                                        
                                        <div class="col-md-6">
                                            <label for="comuna" class="form-label">Comuna *</label>
                                            <select class="form-select @error('comuna') is-invalid @enderror" wire:model="comuna">
                                                <option value="" selected>Selecciona tu comuna</option>
                                                <option>Quilicura</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="region" class="form-label">Región</label>
                                            <input type="text" class="form-control" wire:model="region" value="Metropolitana de Santiago" readonly>
                                        </div>
                                        <div class="col-12">
                                            <label for="ckIndicaciones" class="form-label">Indicaciones para el repartidor (opcional)</label>
                                            <textarea class="form-control" wire:model="indicaciones" rows="2" placeholder="Ej: timbre no funciona, dejar en conserjería, etc."></textarea>
                                        </div>
                                    </div>

                                @elseif($tipoEntrega === 'retiro')

                                    <div id="bloqueRetiro" class="mt-3">
                                        <div class="repulgue my-2" style="--repulgue-color: var(--crema-2);"></div>
                                        <div class="d-flex gap-3 align-items-start" style="background: var(--crema-2); border-radius: 12px; padding: 1rem 1.15rem;">
                                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#004B26" stroke-width="2" style="flex:none;margin-top:2px;">
                                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                                <circle cx="12" cy="10" r="3" />
                                            </svg>
                                            <div>
                                                <p class="fw-bold mb-1" style="color:var(--verde-oscuro);">
                                                    Retiro en tienda Caprixo
                                                </p>
                                                <p class="small mb-0" style="color:#5a6b5f;">
                                                    Mar Egeo 307, Quilicura, Región Metropolitana.
                                                    <br>
                                                    Viernes a Domingo, 12:00–21:00. 
                                                    <br>
                                                    Tu pedido estará listo en 30 minutos aprox.
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                @endif
                            </div>

                            <!-- Paso 2: Medio de pago -->
                            <div class="checkout-card">
                                <div class="d-flex align-items-center gap-3 mb-4">
                                    <span class="checkout-step-badge">2</span>
                                    <h2 class="h5 mb-0">Medio de pago</h2>
                                </div>

                                <div class="d-flex flex-column gap-3">

                                    <label class="pay-option @if($medioPago === 'webpay') selected @endif" id="opcionWebpay">
                                        <input type="radio" wire:model.live="medioPago" value="webpay">
                                        <div class="pay-option-inner">
                                            <span class="pay-radio-dot"></span>
                                            <span class="pay-icon">
                                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="2">
                                                    <rect x="1" y="4" width="22" height="16" rx="2" />
                                                    <line x1="1" y1="10" x2="23" y2="10" />
                                                </svg>
                                            </span>
                                            <span class="flex-grow-1">
                                                <span class="d-flex align-items-center gap-2 flex-wrap">
                                                    <span class="fw-bold" style="color:var(--verde-oscuro);">Webpay
                                                        Plus</span>
                                                    <span class="pay-badge-webpay">Transbank</span>
                                                </span>
                                                <span class="d-block small mt-1" style="color:#5a6b5f;">
                                                    Paga con tarjeta de crédito, débito o prepago en el sitio seguro de Webpay.
                                                </span>
                                            </span>
                                        </div>
                                    </label>

                                    <label class="pay-option @if($medioPago === 'transferencia') selected @endif" id="opcionTransferencia">
                                        <input type="radio" wire:model.live="medioPago" value="transferencia">
                                        <div class="pay-option-inner">
                                            <span class="pay-radio-dot"></span>
                                            <span class="pay-icon">
                                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="2">
                                                    <line x1="3" y1="21" x2="21" y2="21" />
                                                    <path d="M5 21V10M10 21V10M14 21V10M19 21V10" />
                                                    <path d="M2 10l10-6 10 6" />
                                                </svg>
                                            </span>
                                            <span class="flex-grow-1">
                                                <span class="fw-bold" style="color:var(--verde-oscuro);">
                                                    Transferencia electrónica
                                                </span>
                                                <span class="d-block small mt-1" style="color:#5a6b5f;">
                                                    Realiza la transferencia con los datos bancarios y confirmamos tu pedido manualmente.
                                                </span>
                                            </span>
                                        </div>
                                    </label>

                                    @if($medioPago === 'webpay') 

                                        <!-- Panel Webpay -->
                                        <div id="panelWebpay" class="mt-1">
                                            <div class="d-flex gap-3 align-items-start" style="background: var(--crema-2); border-radius: 12px; padding: 1rem 1.15rem;">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#004B26" stroke-width="2" style="flex:none;margin-top:2px;">
                                                    <rect x="3" y="11" width="18" height="10" rx="2" />
                                                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                                </svg>
                                                <p class="small mb-0" style="color:#4a5a4f;">
                                                    Al confirmar, te llevaremos al entorno seguro de <strong>Webpay Plus</strong> para ingresar los datos de tu tarjeta. 
                                                    Caprixo nunca almacena tu número de tarjeta.
                                                </p>
                                            </div>
                                        </div>

                                    @elseif($medioPago === 'transferencia') 

                                        <!-- Panel Transferencia -->
                                        <div id="panelTransferencia" class="mt-1">
                                            <div style="background: var(--crema-2); border-radius: 12px; padding: 1.1rem 1.25rem;">
                                                <p class="fw-bold mb-2" style="color:var(--verde-oscuro);">
                                                    Datos para transferir
                                                </p>
                                                <div class="bank-detail-row">
                                                    <span class="text-muted">Banco</span>
                                                    <span class="fw-bold">Banco Estado</span>
                                                </div>
                                                <div class="bank-detail-row">
                                                    <span class="text-muted">Tipo de cuenta</span>
                                                    <span class="fw-bold">Cuenta Corriente</span>
                                                </div>
                                                <div class="bank-detail-row">
                                                    <span class="text-muted">N° de cuenta</span>
                                                    <span class="fw-bold">00-123-45678-9</span>
                                                </div>
                                                <div class="bank-detail-row">
                                                    <span class="text-muted">RUT</span>
                                                    <span class="fw-bold">76.543.210-K</span>
                                                </div>
                                                <div class="bank-detail-row">
                                                    <span class="text-muted">Nombre</span>
                                                    <span class="fw-bold">Caprixo SpA</span>
                                                </div>
                                                <div class="bank-detail-row">
                                                    <span class="text-muted">Email para comprobante</span>
                                                    <span class="fw-bold">pagos@caprixo.cl</span>
                                                </div>
                                                <button type="button" id="btnCopiarDatos" class="btn-outline-verde w-100 mt-3">Copiar datos bancarios</button>
                                                <p class="small mt-3 mb-0" style="color:#5a6b5f;">
                                                    Tu pedido quedará <strong>pendiente</strong> hasta que confirmemos tu transferencia. 
                                                    Envíanos el comprobante indicando tu N° de orden.
                                                </p>
                                            </div>
                                        </div>

                                    @endif

                                </div>
                            </div>

                        </div>

                        <!-- Resumen del pedido -->
                        <div class="col-lg-5">
                            <div class="checkout-card" style="position: sticky; top: 90px;">

                                <h2 class="h5 mb-3">Resumen de tu pedido</h2>
                                
                                <div id="checkoutItems">
                                    <div class="checkout-summary-item">
                                        @foreach($cart as $idProducto => $product)
                                            <div>
                                                <img src="{{$product['imagen']}}" alt="{{$product['producto']}} {{$product['subproducto']}}">
                                                <div class="flex-grow-1">
                                                <div class="small fw-bold" style="color:var(--verde-oscuro);">
                                                    {{ucwords($product['producto'])}} {{ucwords($product['subproducto'])}}
                                                </div>
                                                <div class="qty-tag">Cantidad: {{$product['cantidad']}}</div>
                                                </div>
                                                <div class="small fw-bold text-rojo">${{number_format($product['total'], 0, ',', '.')}}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="cart-summary px-0 pt-3">
                                    <div class="row-line"><span>Subtotal</span><span id="ckSubtotal">${{number_format($totalPagar, 0, ',', '.')}}</span></div>
                                    <div class="row-line"><span>Envío</span><span id="ckEnvio">$0</span></div>
                                    <div class="row-total"><span>Total</span><span id="ckTotal">${{number_format($totalPagar, 0, ',', '.')}}</span></div>
                                </div>

                                <div class="form-check mb-3">
                                    <input type="checkbox" class="form-check-input @error('numero') is-invalid @enderror" wire:model="aceptaTerminos" value="1">
                                    <label class="form-check-label small" for="aceptaTerminos">
                                        Acepto los <a href="{{route('politicas')}}">términos y políticas</a> de compra. *
                                    </label>
                                    @error('aceptaTerminos')
                                        <br>
                                        <span class="text-danger small">{{ $message }}</span>
                                    @enderror
                                </div>

                                <button type="submit" id="btnConfirmarPedido" class="btn-rojo w-100 py-2">
                                    <div wire:loading.remove wire:target="procesarPedido">
                                        Pagar con {{ucwords($medioPago)}}
                                    </div>
                                    <div wire:loading wire:target="procesarPedido" wire:loading.class="opacity-70" wire:loading.attr="disabled">
                                         Procesando el pedido...
                                    </div>
                                </button>
                                <p class="small text-center mt-3 mb-0 d-flex align-items-center justify-content-center gap-1" style="color:#849486;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="11" width="18" height="10" rx="2" />
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                    </svg>
                                    Compra 100% segura
                                </p>
                            </div>
                        </div>

                    </div>
                </form>
            </div>
        </section>

        <!-- =============== CONFIRMACIÓN TRANSFERENCIA (pedido pendiente) =============== -->
        <div class="modal fade" id="modalPedidoPendiente" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border-radius: 18px; overflow:hidden; border:none;">
                    <div class="modal-body text-center p-4 p-md-5">
                        <div class="sello mx-auto mb-3"
                            style="border-color: var(--dorado); color: var(--dorado); width:80px;height:80px;">
                            <svg viewBox="0 0 24 24" width="34" height="34" fill="none"
                                stroke="var(--dorado)" stroke-width="2.5" stroke-linecap="round"
                                stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" />
                                <polyline points="12 6 12 12 16 14" />
                            </svg>
                        </div>
                        <h3 class="mb-2">¡Pedido registrado!</h3>
                        <p class="text-muted mb-3">Tu pedido <strong id="modalOrdenPendiente">CX-000000</strong> quedó
                            <strong>pendiente</strong> hasta confirmar tu transferencia. Envía tu comprobante a
                            <strong>pagos@caprixo.cl</strong> indicando el número de orden.</p>
                        <div class="d-grid gap-2">
                            <a href="home.html" class="btn-caprixo">Volver al inicio</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- =============== OVERLAY: REDIRECCIÓN A WEBPAY =============== -->
        <div id="overlayWebpay" class="d-none"
            style="position:fixed;inset:0;background:rgba(0,49,28,0.92);z-index:2000;display:flex;align-items:center;justify-content:center;flex-direction:column;color:#fff;text-align:center;padding:2rem;">
            <div class="spinner-border mb-3" role="status" style="color: var(--dorado-suave);"></div>
            <p class="fw-bold mb-1">Redirigiendo a Webpay Plus…</p>
            <p class="small" style="color:#b9c9bd;">No cierres ni recargues esta ventana.</p>
        </div>

    @endif

@push('js')
<script>
document.getElementById('btnCopiarDatos').addEventListener('click', function() {
    const texto =
        'Banco Estado, Cuenta Corriente 00-123-45678-9, RUT 76.543.210-K, Caprixo SpA, pagos@caprixo.cl';
    navigator.clipboard.writeText(texto).then(function() {
        const btn = document.getElementById('btnCopiarDatos');
        const original = btn.textContent;
        btn.textContent = 'Datos copiados ✓';
        setTimeout(function() {
            btn.textContent = original;
        }, 1800);
    });
});
</script>
@endpush
</div>
