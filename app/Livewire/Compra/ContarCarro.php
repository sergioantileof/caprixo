<?php

namespace App\Livewire\Compra;

use Illuminate\Support\Facades\Session;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use Livewire\Component;

class ContarCarro extends Component
{

    public Collection|array $cart;
    public int $totalProductos;
    public int $totalPagar;

    #[On('add-cart-contar')]
    public function boot()
    {
        $this->cart = collect(Session::get('cart', []));
        $this->totalPagar = $this->cart->sum('precio');
        $this->totalProductos = $this->cart->sum('cantidad');
    }

    public function render()
    {
        return view('livewire.compra.contar-carro');
    }
}
