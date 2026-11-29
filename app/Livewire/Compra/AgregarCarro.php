<?php

namespace App\Livewire\Compra;

use App\Services\CarroGestionService;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use Livewire\Component;

class AgregarCarro extends Component
{

    public Collection $cart;
    public int $totalProductos;
    public int $totalPagar;

    #[On('add-cart-lateral')]
    public function boot()
    {
        $this->cart = collect(Session::get('cart', []));
        $this->totalPagar = $this->cart->sum('total');
        $this->totalProductos = $this->cart->sum('cantidad');
    }

    public function deleteCart()
    {
        CarroGestionService::deleteCarro();
        $this->dispatch('add-cart-contar');
        $this->dispatch('add-cart-lateral');
        $this->dispatch('alerta', titulo:'Carro de compras vaciado con éxito', icono:'success');
        $this->render();
    }

    public function removeCart(int $idProducto)
    {

        CarroGestionService::removeCart($this->cart, $idProducto);
        $this->dispatch('add-cart-contar');
        $this->dispatch('add-cart-lateral');
        $this->dispatch('alerta', titulo:'Se eliminó el producto', icono:'success');
        $this->render();
    }
    
    public function updateCart(int $productId, string $accion)
    {

        CarroGestionService::updateCart($this->cart, $productId, $accion);
        $this->dispatch('add-cart-contar');
        $this->dispatch('add-cart-lateral');
        $this->render();
    }
        
    public function render()
    {
        return view('livewire.compra.agregar-carro');
    }
}
