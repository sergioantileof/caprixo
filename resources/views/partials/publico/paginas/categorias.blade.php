<!-- =============== CATEGORÍAS DESTACADAS =============== -->
<section class="section">
    <div class="container-xl">
        <div class="text-center mx-auto mb-5" style="max-width: 640px;">
            <p class="section-eyebrow">Nuestro menú</p>
            <h2 class="section-title">Dos familias de productos, un mismo horno.</h2>
            <p class="section-sub mx-auto">Desde empanadas hasta pan amasado recién salido del horno: todo hecho a mano, todos los días.</p>
        </div>
        <div class="row justify-content-center g-2">
            {{-- <div class="col-sm-6 col-lg-3">
                <a href="{{ route('productos') }}#pizzas" wire:navigate class="text-decoration-none">
                    <div class="info-card text-center h-100">
                        <div class="thumb mb-3" style="border-radius:12px; overflow:hidden; aspect-ratio: 4/3;">
                            <img src="https://images.unsplash.com/photo-1613564834361-9436948817d1?auto=format&fit=crop&w=500&q=80"
                                alt="Pizzas Caprixo" style="width:100%;height:100%;object-fit:cover;">
                        </div>
                        <h3 class="h5 mb-1">Pizzas</h3>
                        <p class="small mb-0" style="color:#5a6b5f;">Napolitana, Romana, Americana y Al Molde</p>
                    </div>
                </a>
            </div> --}}
            <div class="col-sm-6 col-lg-3">
                <a href="{{ route('productos') }}#empanadas-horno" wire:navigate class="text-decoration-none">
                    <div class="info-card text-center h-100">
                        <div class="thumb mb-3" style="border-radius:12px; overflow:hidden; aspect-ratio: 4/3;">
                            <img src="https://caprixo.cl/assets/img/productos/empanada_horno_pino.png" alt="Empanadas al horno Caprixo" style="width:100%;height:100%;object-fit:cover;">
                        </div>
                        <h3 class="h5 mb-1">Empanadas al Horno</h3>
                        <p class="small mb-0" style="color:#5a6b5f;">Pino, Napolitana, Mechada y Queso</p>
                    </div>
                </a>
            </div>
            {{-- <div class="col-sm-6 col-lg-3">
                <a href="{{ route('productos') }}#empanadas-fritas" wire:navigate class="text-decoration-none">
                    <div class="info-card text-center h-100">
                        <div class="thumb mb-3" style="border-radius:12px; overflow:hidden; aspect-ratio: 4/3;">
                            <img src="https://images.unsplash.com/photo-1634069564622-99a828554a02?auto=format&fit=crop&w=500&q=80"
                                alt="Empanadas fritas Caprixo" style="width:100%;height:100%;object-fit:cover;">
                        </div>
                        <h3 class="h5 mb-1">Empanadas Fritas</h3>
                        <p class="small mb-0" style="color:#5a6b5f;">Queso, Camarón y Choclo</p>
                    </div>
                </a>
            </div> --}}
            <div class="col-sm-6 col-lg-3">
                <a href="{{ route('productos') }}#panes" wire:navigate class="text-decoration-none">
                    <div class="info-card text-center h-100">
                        <div class="thumb mb-3" style="border-radius:12px; overflow:hidden; aspect-ratio: 4/3;">
                            <img src="https://caprixo.cl/assets/img/productos/pan_amasado.png" alt="Panes Caprixo" style="width:100%;height:100%;object-fit:cover;">
                        </div>
                        <h3 class="h5 mb-1">Panes</h3>
                        <p class="small mb-0" style="color:#5a6b5f;">Amasado y Dobladitas</p>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>
