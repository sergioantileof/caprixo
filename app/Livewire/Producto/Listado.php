<?php

namespace App\Livewire\Producto;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Subcategoria;
use App\Models\Subproducto;
use App\Services\CarroGestionService;
use Livewire\Attributes\Url;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Collection;

class Listado extends Component
{

    #[Url(as: 'categoria', except: '')]
    public ?string $categoriaId = '';

    public int $totalSubproductos;
    //public object $subcategoriasGenerales;
    //public object $categorias;
    public array $colores;
    public ?string $userId;

    public Collection $cart;

    public function mount()
    {
        $this->cart = collect(Session::get('cart', []));
    }

    public function boot()
    {

        $this->userId = (Auth::check()) ? Auth::user()->id : NULL;
        $this->totalSubproductos = Subproducto::where('enstock', '=', true)->count();
        
        $this->colores = ["bg-crema-2", "", "bg-crema-2", ""];
    }

    public function showSubcategoria(?string $categoriaId)
    {
        //$this->categoriaId = (!empty($categoriaId)) ? $categoriaId : NULL;
        $this->categoriaId = $categoriaId;
        $this->render();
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

        $categoriasGenerales = Categoria::when(['subcategoria'])->where("activo", "=", true)->where("publico", "=", true)->get(); 

        $categorias = Categoria::with(['subcategorias', 'subcategorias.productos', 'productos.subproductos'])
                                ->when(!empty($this->categoriaId), function($query){
                                    $query->where("categorias.slug", "=", $this->categoriaId);
                                })
                                ->where("activo", "=", true)
                                ->where("publico", "=", true);
        $categorias = $categorias->get();

        return view('livewire.producto.listado', compact('categorias', 'categoriasGenerales'));
    }
}
