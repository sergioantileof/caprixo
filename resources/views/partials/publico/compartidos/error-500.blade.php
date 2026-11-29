  <section class="section" style="min-height: calc(100vh - 420px); display:flex; align-items:center;">
      <div class="container-xl">
          <div class="row align-items-center g-5">
              <!-- Ilustración / sello 404 -->
              <div class="col-lg-5 text-center order-lg-2">
                  <div class="error-404-badge mx-auto">
                      <span class="error-404-num">500</span>
                      <span class="error-404-txt">Error de Servidor</span>
                  </div>
                  <div class="repulgue mx-auto mt-4" style="--repulgue-color: var(--crema-2); max-width: 260px;"></div>
              </div>
              <!-- Texto y acciones -->
              <div class="col-lg-7 order-lg-1">
                  <p class="eyebrow text-rojo mb-3"
                      style="text-transform:uppercase; letter-spacing:.2em; font-size:.74rem; font-weight:700;">Error
                      404</p>
                  <h1 class="mb-3">Esta página se horneó de más.</h1>
                  <p class="section-sub mb-4">El enlace que seguiste puede estar roto, vencido, o el producto que
                      buscabas ya no forma parte de nuestro catálogo. Prueba desde aquí:</p>

                  <div class="d-flex flex-wrap gap-3 mb-5">
                      <a href="{{route('home')}}" wire:navigate class="btn-caprixo px-4 py-2">Volver al Home</a>
                      <a href="{{route('productos')}}" wire:navigate class="btn-outline-verde px-4 py-2">Ver los Productos</a>
                  </div>

                  <!-- Buscador rápido -->
                  <div class="info-card" style="max-width: 480px;">
                      <label for="buscador404" class="form-label mb-2">¿Buscabas algo del catálogo?</label>
                      <div class="input-group">
                          <input type="text" class="form-control" id="buscador404" placeholder="Ej: pizza, empanada, pan...">
                          <button class="btn-dorado" type="button" id="btnBuscar404">Buscar</button>
                      </div>
                      <div id="resultados404" class="mt-3 d-none">
                          <p class="small fw-bold mb-2" style="color:#5a6b5f;">Quizás te refieres a:</p>
                          <div id="listaResultados404" class="d-flex flex-column gap-2"></div>
                      </div>
                      <p id="sinResultados404" class="small mt-3 mb-0 d-none" style="color:#849486;">No encontramos
                          productos con ese nombre. Prueba con "pizza", "empanada" o "pan".</p>
                  </div>
              </div>
          </div>
      </div>
  </section>
