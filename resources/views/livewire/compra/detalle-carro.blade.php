<div>
    <section class="section-tight pt-0">
        <div class="container-xl">
            <div class="row g-4">

                <!-- Listado -->
                <div class="col-lg-8">
                    @if ($totalProductos === 0)
                        <div id="carritoVacioPagina" class="info-card">
                            <div class="cart-empty py-5">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <circle cx="9" cy="21" r="1" />
                                    <circle cx="20" cy="21" r="1" />
                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                                </svg>
                                <p class="mb-1 fw-bold">Tu carro está vacío</p>
                                <p class="small mb-4">Explora el catálogo y agrega tus productos favoritos.</p>
                                <a href="{{route('productos')}}" wire:navigate class="btn-caprixo">Ir a la tienda</a>
                            </div>
                        </div>
                    @elseif($totalProductos > 0)
                        <div class="info-card">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr style="color:var(--verde-oscuro);">
                                            <th colspan="2" class="text-center">Producto</th>
                                            <th>Precio</th>
                                            <th>Cantidad</th>
                                            <th>Subtotal</th>
                                            <th>&nbsp;</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($cart as $idProducto => $product)
                                            <tr>
                                                <td>
                                                    <img src="{{$product['imagen']}}" alt="{{ucwords($product['producto'])}} {{ucwords($product['subproducto'])}}" style="grid-area: img;" height="90">
                                                </td>
                                                <td>
                                                    <div style="grid-area: name;">
                                                        <div class="fw-bold" style="color:var(--verde-oscuro);">
                                                            {{ucwords($product['producto'])}} {{ucwords($product['subproducto'])}}
                                                        </div>
                                                        <div class="small" style="color:#849486; text-transform:uppercase; letter-spacing:.05em;">
                                                            {{ucwords($product['categoria'])}}
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div style="grid-area: price;" class="small">
                                                        ${{number_format($product['precio'], 0, ',', '.')}}
                                                    </div>
                                                </td>
                                                <td>
                                                    <div style="grid-area: qty;">
                                                        <div class="qty-control">
                                                            <button type="button" wire:click="updateCart({{$idProducto}}, 'dec')" @if($product['cantidad'] <= 1) disabled @endif>&minus;</button>
                                                            <span class="qty-val">{{ucwords($product['cantidad'])}}</span>
                                                            <button type="button" wire:click="updateCart({{$idProducto}}, 'inc')">&plus;</button>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div style="grid-area: sub;" class="fw-bold text-rojo">
                                                        ${{number_format($product['total'], 0, ',', '.')}}
                                                    </div>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn-remove" style="grid-area: remove;" wire:click="removeCart({{$idProducto}})" title="Eliminar {{ucwords($product['producto'])}} {{ucwords($product['subproducto'])}}">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M3 6h18"/>
                                                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                                            <line x1="10" y1="11" x2="10" y2="17"/>
                                                            <line x1="14" y1="11" x2="14" y2="17"/>
                                                        </svg>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>    
                                </table>                                
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-4 pt-2 flex-wrap gap-2">
                                <a href="{{route('productos')}}" wire:navigate class="btn-outline-verde">&larr; Seguir comprando</a>
                                <button type="button" wire:click="deleteCart" class="btn-rojo">Vaciar carro</button>
                            </div>
                        </div>
                    @endif

                </div>

                <!-- Resumen -->
                <div class="col-lg-4">
                    <div class="info-card" style="position: sticky; top: 90px;">
                        <h2 class="h5 mb-3">Resumen del pedido</h2>

                        <div class="mb-3">
                            <label for="cuponInput" class="form-label">Código de descuento</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="cuponInput" placeholder="CAPRIXO10">
                                <button class="btn-outline-verde" type="button" id="btnAplicarCupon">Aplicar</button>
                            </div>
                            <p id="cuponMsg" class="small mt-2 mb-0"></p>
                        </div>

                        <hr>

                        <div class="row-line d-flex justify-content-between small mb-2">
                            <span>Subtotal</span>
                            <span id="resSubtotal">${{number_format($totalPagar, 0, ',', '.')}}</span>
                        </div>
                        <div class="row-line d-flex justify-content-between small mb-2">
                            <span>Envío</span>
                            <span id="resEnvio">$0</span>
                        </div>
                        <p id="resEnvioMsg" class="small text-verde fw-bold mb-2"></p>
                        <div class="d-flex justify-content-between align-items-center mt-3 mb-3">
                            <span class="h5 mb-0">Total</span>
                            <span class="h4 mb-0 text-rojo" id="resTotal">${{number_format($totalPagar, 0, ',', '.')}}</span>
                        </div>

                        <div class="d-grid">
                            <a href="{{route('carro.compra.verificar')}}" wire:navigate class="btn-rojo py-2" >Pagar ahora</a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>
</div>
