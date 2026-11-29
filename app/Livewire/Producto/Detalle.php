<?php

namespace App\Livewire\Producto;

use App\Models\Subproducto;
use App\Services\CarroGestionService;
use Livewire\Component;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Collection;

class Detalle extends Component
{

    public string $slug;
    public ?object $subproducto;

    public Collection $cart;
    public int $totalProductos;
    public int $totalPagar;
    public int $cantidad;

    public function mount(string $slug)
    {
        $this->slug = $slug;
        $this->cantidad = 1;
        $this->cart = collect(Session::get('cart', []));        
    }

    public function boot()
    {
        $this->subproducto = Subproducto::with(['producto.subcategoria', 'producto', 'atributos', 'atributosEspecificos', 'imagenes'])->where("slug", "=", $this->slug)->first();
    }
    
    public function updateCantidad(string $accion)
    {

        if($accion === 'inc')
        {
            $this->cantidad++;

        }elseif($accion === 'dec')
        {
            $this->cantidad--;
        }

    }

    public function addCarro(int $productId, int $precio, string $categoria, string $subcategoria, string $producto, string $subproducto, string $imagen)
    {

        CarroGestionService::addCarro($this->cart, $productId, $precio, $categoria, $subcategoria, $producto, $subproducto, $imagen);
        $this->dispatch('add-cart-contar');
        $this->dispatch('add-cart-lateral');
        //$this->dispatch('alerta', titulo:'Producto agregado con éxito', icono:'success');

    }

    public function render()
    {
        return view('livewire.producto.detalle');
    }
}
