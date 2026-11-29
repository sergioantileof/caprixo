<!-- =============== DESTACADOS =============== -->
<section class="section bg-crema-2">
    <div class="container-xl">
        <div class="d-flex align-items-end justify-content-between flex-wrap gap-2 mb-4">
            <div>
                <p class="section-eyebrow mb-1">Los favoritos</p>
                <h2 class="section-title mb-0">Lo más pedido esta semana</h2>
            </div>
            <a href="{{ route('productos') }}" wire:navigate class="btn-outline-verde">Ver todo el catálogo</a>
        </div>
        <div class="row justify-content-center g-3">

            {{-- <div class="col-sm-6 col-lg-3">
          <div class="product-card">
            <div class="thumb">
              <span class="cat-tag">Pizzas</span>
              <img src="https://images.unsplash.com/photo-1595708684082-a173bb3a06c5?auto=format&fit=crop&w=800&q=80" alt="Pizza Napolitana">
            </div>
            <div class="body">
              <h3>Pizza Napolitana</h3>
              <p class="desc">Tomate confitado, mozzarella y albahaca fresca.</p>
              <div class="foot">
                <span class="price">$9.990</span>
                <button type="button" class="btn-add" data-add-to-cart="p1">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                  Añadir
                </button>
              </div>
            </div>
          </div>
        </div> --}}

            <div class="col-sm-6 col-lg-3">
                <div class="product-card">
                    <div class="thumb">
                        <span class="cat-tag">Empanadas al Horno</span>
                        <img src="https://caprixo.cl/assets/img/productos/empanada_horno_pino.png" alt="Empanada Pino Tradicional">
                    </div>
                    <div class="body">
                        <h3>Pino Tradicional</h3>
                        <p class="desc">Carne picada, cebolla, huevo y aceituna.</p>
                        <div class="foot">
                            <span class="price">$2.590</span>
                            <button type="button" class="btn-add" data-add-to-cart="e1">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="9" cy="21" r="1" />
                                    <circle cx="20" cy="21" r="1" />
                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                                </svg>
                                Añadir
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="product-card">
                    <div class="thumb">
                        <span class="cat-tag">Empanadas al Horno</span>
                        <img src="https://caprixo.cl/assets/img/productos/imagen_producto_no_disponible.png" alt="Empanada Queso Camarón">
                    </div>
                    <div class="body">
                        <h3>Queso Camarón</h3>
                        <p class="desc">Camarones salteados y queso mozzarella.</p>
                        <div class="foot">
                            <span class="price">$2.590</span>
                            <button type="button" class="btn-add" data-add-to-cart="f3">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="9" cy="21" r="1" />
                                    <circle cx="20" cy="21" r="1" />
                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                                </svg>
                                Añadir
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="product-card">
                    <div class="thumb">
                        <span class="cat-tag">Panes</span>
                        <img src="https://caprixo.cl/assets/img/productos/pan_amasado.png" alt="Pan Amasado">
                    </div>
                    <div class="body">
                        <h3>Pan Amasado</h3>
                        <p class="desc">Pan casero horneado con lentitud, bolsa de 4 unidades.</p>
                        <div class="foot">
                            <span class="price">$1.000</span>
                            <button type="button" class="btn-add" data-add-to-cart="b1">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="9" cy="21" r="1" />
                                    <circle cx="20" cy="21" r="1" />
                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                                </svg>
                                Añadir
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>
