<!-- =============== HERO =============== -->
<section class="hero">
    <div class="container-xl py-5">
        <div class="row align-items-center g-5 py-4">
            <div class="col-lg-6">
                <p class="eyebrow mb-3">
                    Horneamos
                </p>
                <h1 class="mb-3">
                    El sabor de siempre, todos los días.
                </h1>
                <p class="lead-text">
                    En Caprixo horneamos empanadas y panes con recetas que tienen historia. Pide en línea y retira en tienda o recibe en la puerta de tu casa.
                </p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a href="{{route('productos')}}" wire:navigate class="btn-dorado">Ver productos</a>
                    <a href="{{route('contacto')}}" wire:navigate class="btn-nav-outline" style="border-color: var(--dorado-suave);">Conócenos</a>
                </div>
                <div class="d-flex gap-4 mt-5">
                    <div class="sello"><span class="sello-num">5+</span><span class="sello-txt">Años</span></div>
                    <div class="sello"><span class="sello-num">9</span><span class="sello-txt">Productos</span></div>
                    <div class="sello"><span class="sello-num">4.9</span><span class="sello-txt">Valoración</span></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-photo">
                    <img src="https://caprixo.cl/assets/img/foto_general_empanadas.png" alt="Empanadas">
                </div>
            </div>
        </div>
    </div>
    <div class="repulgue repulgue-up" style="--repulgue-color: var(--crema);"></div>
</section>