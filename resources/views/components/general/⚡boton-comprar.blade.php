<?php

use Livewire\Component;

new class extends Component
{
    public int $subproductoId;
    public int $cantidad = 1;

    public function comprar()
    {
        dd("Estás comprando la cantidad de " . $this->cantidad . " del producto " . $this->subproductoId);
    }
};
?>
<div class="group-sm">
    <div class="stepper-type-1">
        <input class="form-control" type="number" min="1" max="20" wire:model.live="cantidad">
    </div>
    <button class="text-top btn btn-burnt-sienna btn-shape-circle" wire:click="comprar"><span>Comprar ({{$cantidad}})</span></button>
</div>