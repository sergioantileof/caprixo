<?php

use App\Models\Producto;
use Livewire\Component;

new class extends Component
{
    public string $slug;

    public object $producto;

    public function mount()
    {
        $this->producto = Producto::with(['subproductos'])->where('productos.slug', '=', $this->slug)->first();
    }

};
?>

<div>
    <section class="section-50 section-sm-100">
        <div class="container">
            <div class="row justify-content-xs-center">
                <div class="col-sm-6 text-lg-start">
                    <!-- Slick Carousel-->
                    <div class="slick-slider carousel-parent" data-arrows="false" data-loop="false" data-dots="false" data-swipe="false" data-items="1" data-child="#child-carousel" data-for="#child-carousel">
                        <div class="item">
                            <img class="img-responsive reveal-inline-block" src="{{asset('assets/images/'.$producto->imagen)}}" alt="" width="542" height="448"/>
                        </div>
                    </div>
                    <div class="slick-slider slick-slider-single-item align-center" id="child-carousel" data-for=".carousel-parent" data-arrows="false" data-loop="false" data-dots="false" data-swipe="true" data-items="3" data-xs-items="3" data-sm-items="3" data-md-items="4" data-lg-items="5" data-slide-to-scroll="1">
                        <div class="item">
                            <div>
                                <img src="{{asset('assets/images/product-thumb-01-84x69.png')}}" alt="" width="84" height="69"/>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-5 text-sm-start offset-top-60 offset-sm-top-0">
                    <div class="reveal-xs-flex justify-content-xs-center align-content-xs-center justify-content-sm-start">
                        <h4 class="font-default">{{ucwords($producto->titulo)}}</h4>
                        <div class="inset-xs-left-50 offset-top-0">
                            <div class="team-member-position team-member-position-burnt-sienna">
                                <span class="big text-italic text-middle">Hot</span>
                            </div>
                        </div>
                    </div>
                    <div class="offset-top-15">
                        <p>Turkey / Alfalfa / Lettuce / Chicken Beef / Tomatoes</p>
                    </div>
                    <hr class="offset-top-30 veil reveal-sm-block">
                    <div class="offset-top-30">
                        <div class="responsive-tabs responsive-tabs-shop responsive-tabs-horizontal">
                            <ul class="resp-tabs-list">
                                @foreach($producto->subproductos as $subproducto)
                                    <li><span class="price">${{$subproducto->precio}}</span><span class="icon icon-circle">{{$subproducto->subtitulo}}</span></li>
                                @endforeach
                            </ul>
                            <div class="resp-tabs-container">
                                <div>
                                    <div class="progress-linear" data-to="43">
                                        <div class="progress-header clearfix">
                                            <div class="text-start">
                                                <p class="text-uppercase">energía</p>
                                            </div>
                                        </div>
                                        <div class="progress-bar-linear-wrap offset-top-5">
                                            <div class="progress-bar-linear bg-primary" style="width: 43%;"></div>
                                            <span class="progress-text">510kcal</span><span class="text-bold progress-value">43</span>
                                        </div>
                                    </div>
                                    <div class="progress-linear" data-to="59">
                                        <div class="progress-header clearfix">
                                            <div class="text-start">
                                                <p class="text-uppercase">proteínas</p>
                                            </div>
                                        </div>
                                        <div class="progress-bar-linear-wrap offset-top-5">
                                            <div class="progress-bar-linear bg-burnt-sienna" style="width: 59%;"></div>
                                            <span class="progress-text">44g</span><span class="text-bold progress-value">59</span>
                                        </div>
                                    </div>
                                    <div class="progress-linear" data-to="20">
                                        <div class="progress-header clearfix">
                                            <div class="text-start">
                                                <p class="text-uppercase">carbohidratos</p>
                                            </div>
                                        </div>
                                        <div class="progress-bar-linear-wrap offset-top-5">
                                            <div class="progress-bar-linear bg-silver-tree" style="width: 20%;"></div>
                                            <span class="progress-text">50g</span><span class="text-bold progress-value">20</span>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <div class="progress-linear" data-to="30">
                                        <div class="progress-header clearfix">
                                        <div class="text-start">
                                            <p class="text-uppercase">energy value</p>
                                        </div>
                                        </div>
                                        <div class="progress-bar-linear-wrap offset-top-5">
                                        <div class="progress-bar-linear bg-primary" style="width: 30%;"></div><span class="progress-text">360kcal</span><span class="text-bold progress-value">30</span>
                                        </div>
                                    </div>
                                    <div class="progress-linear" data-to="39">
                                        <div class="progress-header clearfix">
                                        <div class="text-start">
                                            <p class="text-uppercase">proteins</p>
                                        </div>
                                        </div>
                                        <div class="progress-bar-linear-wrap offset-top-5">
                                        <div class="progress-bar-linear bg-burnt-sienna" style="width: 39%;"></div><span class="progress-text">24g</span><span class="text-bold progress-value">39</span>
                                        </div>
                                    </div>
                                    <div class="progress-linear" data-to="15">
                                        <div class="progress-header clearfix">
                                        <div class="text-start">
                                            <p class="text-uppercase">carbohydrates</p>
                                        </div>
                                        </div>
                                        <div class="progress-bar-linear-wrap offset-top-5">
                                        <div class="progress-bar-linear bg-silver-tree" style="width: 15%;"></div><span class="progress-text">40g</span><span class="text-bold progress-value">15</span>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <div class="progress-linear" data-to="30">
                                        <div class="progress-header clearfix">
                                        <div class="text-start">
                                            <p class="text-uppercase">energy value</p>
                                        </div>
                                        </div>
                                        <div class="progress-bar-linear-wrap offset-top-5">
                                        <div class="progress-bar-linear bg-primary" style="width: 30%;"></div><span class="progress-text">360kcal</span><span class="text-bold progress-value">30</span>
                                        </div>
                                    </div>
                                    <div class="progress-linear" data-to="39">
                                        <div class="progress-header clearfix">
                                        <div class="text-start">
                                            <p class="text-uppercase">proteins</p>
                                        </div>
                                        </div>
                                        <div class="progress-bar-linear-wrap offset-top-5">
                                        <div class="progress-bar-linear bg-burnt-sienna" style="width: 39%;"></div><span class="progress-text">24g</span><span class="text-bold progress-value">39</span>
                                        </div>
                                    </div>
                                    <div class="progress-linear" data-to="15">
                                        <div class="progress-header clearfix">
                                        <div class="text-start">
                                            <p class="text-uppercase">carbohydrates</p>
                                        </div>
                                        </div>
                                        <div class="progress-bar-linear-wrap offset-top-5">
                                        <div class="progress-bar-linear bg-silver-tree" style="width: 15%;"></div><span class="progress-text">40g</span><span class="text-bold progress-value">15</span>
                                        </div>
                                    </div>
                                </div>                                
                            </div>
                        </div>
                    </div>
                    <div class="offset-top-45">
                        @livewire('general.boton-comprar', ['subproductoId' => $producto->id])
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="text-start">
        <div class="responsive-tabs responsive-tabs-horizontal responsive-tabs-horizontal-background">
        <ul class="resp-tabs-list container">
            <li>Description</li>
            <li>Delivery</li>
        </ul>
        <div class="resp-tabs-container">
            <div>
            <p class="text-base">Chicken beef cooked over charcoal and onions on the grill, hot pepper, lettuce, tomatoes,double American cheddar cheese sauce. Some things never go out of style, and our chargrilled Classic Burger is no exception. Served on a toasted Kaiser with lettuce, red onion, Roma tomato, mayo and pickle slices, and, as always, fresh hand-cut fries. Add bacon and/or cheese – they’re worth their weight in deliciousness.</p>
            <div class="unit unit-horizontal unit-spacing-xs offset-top-20">
                <div class="unit-left">
                <p class="h6">Ingredients:</p>
                </div>
                <div class="unit-body">
                <p>Turkey / Alfalfa / Lettuce / Chicken Beef / Tomatoes</p>
                </div>
            </div>
            </div>
            <div>
            <p class="text-base">Here you can read some details about a nifty little lifecycle of your order's journey from the time you place your order to your new treasures arriving at your doorstep. At first, you choose the product you like. Then you put into your shopping cart and pass the checkout process in a few clicks. Our store offers several payment and delivery methods, so after placing your order, you'll have an opportunity to choose which one is the most convenient for you.</p>
            </div>
        </div>
        </div>
    </section>
</div>