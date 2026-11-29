<?php

use App\Models\Categoria;
use Livewire\Component;

new class extends Component
{

    public object $categorias;

    public function mount()
    {
        $this->categorias = Categoria::with(['subcategoria', 'productos', 'productos.subproductos', 'productos.subproductos.producto'])->orderBy('categorias.id', 'asc')->get();
    }
};
?>
<div>
    <section class="section-50 section-sm-top-80 section-sm-bottom-100 bg-gray-lighter">
        <h3>Nuestro Menu</h3>
        <div class="responsive-tabs responsive-tabs-button responsive-tabs-horizontal responsive-tabs-carousel offset-top-40">
            <ul class="resp-tabs-list">
                @foreach($categorias as $categoria)
                    <li>{{$categoria->titulo}}</li>
                @endforeach
            </ul>
            <div class="resp-tabs-container text-start">
                @foreach($categorias as $categoria)
                    <div>
                        <div class="slick-slider slick-tab-centered" data-arrows="true" data-loop="true" data-dots="false" data-swipe="true" data-items="1" data-xs-items="1" data-sm-items="2" data-md-items="3" data-lg-items="3" data-xl-items="3" data-center-mode="true" data-center-padding="10">
                            @foreach($categoria->productos as $producto)
                                <div class="item">
                                    <div class="thumbnail-menu-modern">
                                        <figure><img class="img-responsive" src="{{asset('assets/images/'.$producto->imagen)}}" alt="" width="310" height="260"/></figure>
                                        <div class="caption">
                                            <h5><a class="link link-default" href="{{route('detalle', [$producto->slug])}}">{{ucwords($producto->titulo)}}</a></h5>
                                            <p class="text-italic">{{ucwords($producto->titulo)}}</p>
                                            <p class="price">2.500</p>
                                            <a class="btn btn-shape-circle btn-burnt-sienna offset-top-15" href="{{route('detalle', [$producto->slug])}}">
                                                Comprar
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</div>