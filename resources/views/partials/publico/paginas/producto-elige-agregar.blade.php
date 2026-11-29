<!-- =============== HERO TIENDA =============== -->
<section class="hero">
    <div class="container-xl py-5">
        <div class="row align-items-center g-5 py-4">
            <div class="col-lg-7">
                <p class="eyebrow mb-3">Catálogo Caprixo</p>
                <h1 class="mb-3">Elige, agrega al carro y arma tu pedido en minutos.</h1>
                <p class="lead-text">
                    Empanadas horneadas y panes recién salidos del horno. Todo el catálogo está aquí — usa los filtros o el carro flotante para armar tu compra.
                </p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="{{route('productos')}}#panes" wire:navigate class="btn-dorado">
                        Ver Panes
                    </a>
                    <a href="{{route('productos')}}#empanadas" wire:navigate class="btn-nav-outline" style="border-color: var(--dorado-suave);">
                      Ver Empanadas
                    </a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="hero-photo">
                    <img src="https://caprixo.cl/assets/img/foto_general_empanadas.png" alt="Pizza recién horneada Caprixo">
                </div>
            </div>
        </div>
    </div>
    <div class="repulgue repulgue-up" style="--repulgue-color: var(--crema);"></div>
</section>
