<div class="offcanvas offcanvas-end offcanvas-cart" tabindex="-1" id="offcanvasCarrito" aria-labelledby="offcanvasCarritoLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="offcanvasCarritoLabel">Tu carro de compras</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column p-0">
        <div id="cartItemsContainer" class="flex-grow-1 overflow-auto px-3 pt-2">
            @if($totalProductos === 0)
            
                <div class="cart-empty">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <p class="mb-1 fw-bold">Tu carro está vacío</p>
                    <p class="small mb-0">Agrega pizzas, empanadas o panes desde el catálogo.</p>
                </div>

            @elseif($totalProductos > 0)

                @foreach($cart as $idProducto => $product)
                    <div class="cart-item" data-line="{{$idProducto}}">
                        <img src="{{$product['imagen']}}" alt="{{ucwords($product['producto'])}} {{ucwords($product['subproducto'])}}">
                        <div class="ci-body">
                            <div class="ci-name">
                                {{ucwords($product['producto'])}} {{ucwords($product['subproducto'])}}
                            </div>
                            <div class="ci-cat">
                                {{ucwords($product['categoria'])}}
                            </div>
                            <div class="d-flex align-items-center justify-content-between mt-2">
                                <div class="qty-control">
                                <button type="button" wire:click="updateCart({{$idProducto}}, 'dec')" @if($product['cantidad'] <= 1) disabled @endif>&minus;</button>
                                <span class="qty-val">{{$product['cantidad']}}</span>
                                <button type="button" wire:click="updateCart({{$idProducto}}, 'inc')">&plus;</button>
                                </div>
                                <span class="ci-price">${{number_format($product['total'], 0, ',', '.')}}</span>
                            </div>
                        </div>
                        <button type="button" class="btn-remove align-self-start" wire:click="removeCart({{$idProducto}})" title="Eliminar {{$product['producto']}} {{$product['subproducto']}} del carro">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 6h18"/>
                                <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                <line x1="10" y1="11" x2="10" y2="17"/>
                                <line x1="14" y1="11" x2="14" y2="17"/>
                            </svg>
                        </button>
                    </div>
                @endforeach

            @endif
        </div>
        <div id="cartSummaryContainer">
            <div class="cart-summary">
                @if($totalProductos > 0)
                    <p class="small text-verde fw-bold mb-3">Agrega $10.000 más y el envío es gratis 🎉</p>
                    <p class="small text-verde fw-bold mb-3">¡Tienes envío gratis! 🎉</p>

                    <div class="row-line"><span>Subtotal</span><span>${{number_format($totalPagar, 0, ',', '.')}}</span></div>
                    <div class="row-line"><span>Envío</span><span>Gratis : $1.500</span></div>
                    <div class="row-total"><span>Total</span><span>${{number_format($totalPagar, 0, ',', '.')}}</span></div>
                    <div class="d-grid gap-2">
                        {{-- <button type="button" class="btn-rojo">Pagar ahora</button> --}}
                        <a href="{{route('carro.compra.verificar')}}" wire:navigate class="btn-rojo py-2" >Pagar ahora</a>
                        <div class="row">
                            <div class="col-6 mt-3">
                                <a href="{{route('carro.compras')}}" wire:navigate class="btn-outline-verde text-center w-100">Ver Carro</a>
                            </div>
                            <div class="col-6 mt-1">
                                <button type="button" class="btn-outline-rojo w-100" wire:click="deleteCart" >Vaciar Carro</button>
                            </div>
                        </div>
                    </div>
                @endif
            </div>            
        </div>
    </div>
</div>