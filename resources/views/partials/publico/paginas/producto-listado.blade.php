  <!-- =============== FILTROS DE CATEGORÍA =============== -->
  <div class="container-xl">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 py-4"
          style="position: sticky; top: 0; z-index: 20; background: var(--crema);">
          <div class="category-pills" role="tablist" aria-label="Filtrar por categoría">
              <button type="button" class="category-pill active" data-filter="todos">Todos</button>
              {{-- <button type="button" class="category-pill" data-filter="pizzas">Pizzas</button> --}}
              <button type="button" class="category-pill" data-filter="empanadas-horno">Empanadas al Horno</button>
              {{-- <button type="button" class="category-pill" data-filter="empanadas-fritas">Empanadas Fritas</button> --}}
              <button type="button" class="category-pill" data-filter="panes">Panes</button>
          </div>
          <p class="small mb-0" style="color:#6b7a70;"><span id="totalProductosLabel">16</span> productos disponibles
          </p>
      </div>
  </div>

  <section id="pizzas" class="section-tight catalog-section" data-section="pizzas">
      <div class="container-xl">
          <div class="d-flex align-items-end justify-content-between flex-wrap gap-2 mb-4">
              <div>
                  <p class="section-eyebrow mb-1">Pizzas</p>
                  <h2 class="section-title mb-1">Pizzas</h2>
                  <p class="section-sub mb-0">
                      Masa artesanal horneada, en cuatro estilos distintos.</p>
              </div>
          </div>
          <div class="row g-4">
              <div class="col-sm-6 col-lg-3 product-item" data-cat="pizzas">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Pizzas</span>
                          <img src="https://images.unsplash.com/photo-1595708684082-a173bb3a06c5?auto=format&fit=crop&w=800&q=80"
                              alt="Pizza Napolitana" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Pizza Napolitana</h3>
                          <p class="desc">Tomate confitado, mozzarella, albahaca fresca y un hilo de oliva. Horneada
                              en horno de piedra.</p>
                          <div class="foot">
                              <span class="price">$9.990</span>
                              <button type="button" class="btn-add" data-add-to-cart="p1">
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
              <div class="col-sm-6 col-lg-3 product-item" data-cat="pizzas">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Pizzas</span>
                          <img src="https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?auto=format&fit=crop&w=800&q=80"
                              alt="Pizza Romana" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Pizza Romana</h3>
                          <p class="desc">Masa fina y crocante, orégano, mozzarella y salame picante al estilo romano.
                          </p>
                          <div class="foot">
                              <span class="price">$10.990</span>
                              <button type="button" class="btn-add" data-add-to-cart="p2">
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
              <div class="col-sm-6 col-lg-3 product-item" data-cat="pizzas">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Pizzas</span>
                          <img src="https://images.unsplash.com/photo-1604382354936-07c5d9983bd3?auto=format&fit=crop&w=800&q=80"
                              alt="Pizza Americana" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Pizza Americana</h3>
                          <p class="desc">Jamón, mozzarella y aceitunas: la clásica favorita de toda la familia.</p>
                          <div class="foot">
                              <span class="price">$9.490</span>
                              <button type="button" class="btn-add" data-add-to-cart="p3">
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
              <div class="col-sm-6 col-lg-3 product-item" data-cat="pizzas">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Pizzas</span>
                          <img src="https://images.unsplash.com/photo-1613564834361-9436948817d1?auto=format&fit=crop&w=800&q=80"
                              alt="Pizza Al Molde" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Pizza Al Molde</h3>
                          <p class="desc">Masa alta y esponjosa horneada en molde, doble queso mozzarella y orégano.
                          </p>
                          <div class="foot">
                              <span class="price">$11.490</span>
                              <button type="button" class="btn-add" data-add-to-cart="p4">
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

  <section id="empanadas-horno" class="section-tight bg-crema-2 catalog-section" data-section="empanadas-horno">
      <div class="container-xl">
          <div class="d-flex align-items-end justify-content-between flex-wrap gap-2 mb-4">
              <div>
                  <p class="section-eyebrow mb-1">Empanadas Horno</p>
                  <h2 class="section-title mb-1">Empanadas al Horno</h2>
                  <p class="section-sub mb-0">Doradas de a poco, con rellenos generosos y masa liviana.</p>
              </div>
          </div>
          <div class="row g-4">
              <div class="col-sm-6 col-lg-3 product-item" data-cat="empanadas-horno">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Empanadas Horno</span>
                          <img src="https://images.unsplash.com/photo-1679310249395-ae267ae0d273?auto=format&fit=crop&w=800&q=80"
                              alt="Empanada Pino Tradicional" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Empanada Pino Tradicional</h3>
                          <p class="desc">Carne cortada a cuchillo, cebolla caramelizada, huevo duro y aceituna.</p>
                          <div class="foot">
                              <span class="price">$1.690</span>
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
              <div class="col-sm-6 col-lg-3 product-item" data-cat="empanadas-horno">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Empanadas Horno</span>
                          <img src="https://images.unsplash.com/photo-1548228586-171fb0887ac0?auto=format&fit=crop&w=800&q=80"
                              alt="Empanada Pino Champiñón" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Empanada Pino Champiñón</h3>
                          <p class="desc">Pino de vacuno salteado con champiñones frescos, horneada hasta dorar.</p>
                          <div class="foot">
                              <span class="price">$1.790</span>
                              <button type="button" class="btn-add" data-add-to-cart="e2">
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
              <div class="col-sm-6 col-lg-3 product-item" data-cat="empanadas-horno">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Empanadas Horno</span>
                          <img src="https://images.unsplash.com/photo-1624128082309-35000879a89f?auto=format&fit=crop&w=800&q=80"
                              alt="Empanada Napolitana" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Empanada Napolitana</h3>
                          <p class="desc">Tomate, mozzarella, orégano y aceitunas dentro de una masa horneada
                              crocante.</p>
                          <div class="foot">
                              <span class="price">$1.690</span>
                              <button type="button" class="btn-add" data-add-to-cart="e3">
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
              <div class="col-sm-6 col-lg-3 product-item" data-cat="empanadas-horno">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Empanadas Horno</span>
                          <img src="https://images.unsplash.com/photo-1624128082323-beb6b8b508db?auto=format&fit=crop&w=800&q=80"
                              alt="Empanada de Queso" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Empanada de Queso</h3>
                          <p class="desc">Mozzarella derretida envuelta en masa dorada al horno, simple y perfecta.
                          </p>
                          <div class="foot">
                              <span class="price">$1.590</span>
                              <button type="button" class="btn-add" data-add-to-cart="e4">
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
              <div class="col-sm-6 col-lg-3 product-item" data-cat="empanadas-horno">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Empanadas Horno</span>
                          <img src="https://images.unsplash.com/photo-1608039783021-6116a558f0c5?auto=format&fit=crop&w=800&q=80"
                              alt="Empanada Queso Champiñón" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Empanada Queso Champiñón</h3>
                          <p class="desc">Combinación cremosa de queso mozzarella y champiñones salteados.</p>
                          <div class="foot">
                              <span class="price">$1.790</span>
                              <button type="button" class="btn-add" data-add-to-cart="e5">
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

  <section id="empanadas-fritas" class="section-tight catalog-section" data-section="empanadas-fritas">
      <div class="container-xl">
          <div class="d-flex align-items-end justify-content-between flex-wrap gap-2 mb-4">
              <div>
                  <p class="section-eyebrow mb-1">Empanadas Fritas</p>
                  <h2 class="section-title mb-1">Empanadas Fritas</h2>
                  <p class="section-sub mb-0">Crocantes por fuera, calientes por dentro. Perfectas para compartir.</p>
              </div>
          </div>
          <div class="row g-4">
              <div class="col-sm-6 col-lg-3 product-item" data-cat="empanadas-fritas">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Empanadas Fritas</span>
                          <img src="https://images.unsplash.com/photo-1624128082319-2210acebc3c4?auto=format&fit=crop&w=800&q=80"
                              alt="Empanada Frita de Queso" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Empanada Frita de Queso</h3>
                          <p class="desc">Masa frita al momento, crocante por fuera y rellena de queso bien
                              derretido.</p>
                          <div class="foot">
                              <span class="price">$1.690</span>
                              <button type="button" class="btn-add" data-add-to-cart="f1">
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
              <div class="col-sm-6 col-lg-3 product-item" data-cat="empanadas-fritas">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Empanadas Fritas</span>
                          <img src="https://images.unsplash.com/photo-1619683551918-8479aaa01a94?auto=format&fit=crop&w=800&q=80"
                              alt="Empanada Frita Queso Champiñón" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Empanada Frita Queso Champiñón</h3>
                          <p class="desc">Queso mozzarella y champiñones salteados en una masa frita bien dorada.</p>
                          <div class="foot">
                              <span class="price">$1.890</span>
                              <button type="button" class="btn-add" data-add-to-cart="f2">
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
              <div class="col-sm-6 col-lg-3 product-item" data-cat="empanadas-fritas">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Empanadas Fritas</span>
                          <img src="https://images.unsplash.com/photo-1634069564622-99a828554a02?auto=format&fit=crop&w=800&q=80"
                              alt="Empanada Frita Queso Camarón" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Empanada Frita Queso Camarón</h3>
                          <p class="desc">Camarones salteados en salsa de queso, un clásico de las picadas chilenas.
                          </p>
                          <div class="foot">
                              <span class="price">$2.190</span>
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
              <div class="col-sm-6 col-lg-3 product-item" data-cat="empanadas-fritas">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Empanadas Fritas</span>
                          <img src="https://images.unsplash.com/photo-1626004780818-2d86aa3fb60f?auto=format&fit=crop&w=800&q=80"
                              alt="Empanada Frita Queso Choclo" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Empanada Frita Queso Choclo</h3>
                          <p class="desc">Cremoso choclo con queso derretido: el equilibrio entre dulce y salado.</p>
                          <div class="foot">
                              <span class="price">$1.890</span>
                              <button type="button" class="btn-add" data-add-to-cart="f4">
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

  <section id="panes" class="section-tight bg-crema-2 catalog-section" data-section="panes">
      <div class="container-xl">
          <div class="d-flex align-items-end justify-content-between flex-wrap gap-2 mb-4">
              <div>
                  <p class="section-eyebrow mb-1">Panes</p>
                  <h2 class="section-title mb-1">Panes</h2>
                  <p class="section-sub mb-0">El complemento perfecto para el once o para acompañar cualquier plato.
                  </p>
              </div>
          </div>
          <div class="row g-4">
              <div class="col-sm-6 col-lg-3 product-item" data-cat="panes">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Panes</span>
                          <img src="https://images.unsplash.com/photo-1667113227378-f4fe9f7cd468?auto=format&fit=crop&w=800&q=80"
                              alt="Pan Amasado" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Pan Amasado</h3>
                          <p class="desc">Pan casero tradicional horneado en piedra. Bolsa de 6 unidades, ideal para
                              el once.</p>
                          <div class="foot">
                              <span class="price">$2.490</span>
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
              <div class="col-sm-6 col-lg-3 product-item" data-cat="panes">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Panes</span>
                          <img src="https://images.unsplash.com/photo-1667113227259-6d3d1d9a779f?auto=format&fit=crop&w=800&q=80"
                              alt="Chiabatta" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Chiabatta</h3>
                          <p class="desc">Pan italiano de corteza crocante y miga alveolada, horneado a diario.</p>
                          <div class="foot">
                              <span class="price">$2.890</span>
                              <button type="button" class="btn-add" data-add-to-cart="b2">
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
              <div class="col-sm-6 col-lg-3 product-item" data-cat="panes">
                  <div class="product-card">
                      <div class="thumb">
                          <span class="cat-tag">Panes</span>
                          <img src="https://images.unsplash.com/photo-1609525313344-a56b96f20718?auto=format&fit=crop&w=800&q=80"
                              alt="Pan Hamburguesa" loading="lazy">
                      </div>
                      <div class="body">
                          <h3>Pan Hamburguesa</h3>
                          <p class="desc">Pan brioche suave y ligeramente dulce, ideal para tus sándwiches. Bolsa de
                              4 unidades.</p>
                          <div class="foot">
                              <span class="price">$2.190</span>
                              <button type="button" class="btn-add" data-add-to-cart="b3">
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
