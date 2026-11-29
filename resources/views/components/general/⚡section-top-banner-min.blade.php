<?php

use Livewire\Component;

new class extends Component
{
    public string $titulo;
    public string $origen;
    public string $route;
};
?>

<div>
    <section class="text-center section-34 section-sm-60 section-md-top-100 section-md-bottom-105 bg-image bg-image-breadcrumbs">
        <div class="container">
        <div class="row g-0">
            <div class="col-xs-12 col-xl-preffix-1 col-xl-11">
            <p class="h3 text-white">{{ucwords($titulo)}}</p>
            <ul class="breadcrumbs-custom offset-top-10">
                <li><a href="{{route($route)}}">{{ucwords($origen)}}</a></li>
                <li class="active">{{ucwords($titulo)}}</li>
            </ul>
            </div>
        </div>
        </div>
    </section>
</div>