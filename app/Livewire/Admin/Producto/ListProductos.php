<?php

namespace App\Livewire\Admin\Producto;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Subcategoria;
use Livewire\Attributes\Url;
use Livewire\Component;

class ListProductos extends Component
{

    #[Url(as: 't', except: '')]
    public string $tituloProducto = '';

    #[Url(as: 's', except: NULL)]
    public ?int $subcategoriaIdFiltro = NULL;

    #[Url(as: 'c', except: NULL)]
    public ?int $categoriaIdFiltro = NULL;

    // public object $subcategorias;
    // public object $categorias;
    // public object $productos;

    public string $accion = 'agregar';

    public ?int $idProducto;
    public ?string $titulo;
    public ?int $subcategoriaId;
    public bool $publico;
    public ?bool $activo;

    protected $listeners = [
        'actualizaComponente' => 'boot'
    ];

    protected array $rules = [
        'titulo' => ['required', 'max:40'],
        'subcategoriaId' => ['required'],
        'activo' => ['required'],
    ];  

    public function boot()
    {
        $this->accion = "agregar";
    }

    public function editar(int $idProducto)
    {
        
        $this->resetValidation();

        $this->accion = "editar";
        $producto = Producto::find($idProducto);
        $this->idProducto = $idProducto;
        $this->titulo = $producto->titulo;
        $this->subcategoriaId = $producto->subcategoria_id;
        $this->publico = $producto->publico;
        $this->activo = $producto->activo;
        $this->dispatch("modal", id:"modalProducto", estado:"show");
    }

    public function actualizar()
    {

        $this->validate($this->rules);

        try{

            $producto = Producto::with(['subcategoria', 'subcategoria.categoria'])->find($this->idProducto);

            $slugProducto = $producto->subcategoria->categoria->slug;
            $slugSubproducto = $producto->subcategoria->slug;
            $slugSubproducto = $slugProducto . "-" . $slugSubproducto ."-". str_replace(" ", "-", $this->titulo);

            Producto::where("id", "=", $this->idProducto)
            ->update([
                "slug" => $slugSubproducto,
                "titulo" => $this->titulo,
                "subcategoria_id" => $this->subcategoriaId,
                "publico" => $this->publico,
                "activo" => $this->activo,
                "updated_at" => NOW(),
            ]);

            $this->reset(["titulo", "subcategoriaId", "publico", "activo"]);
            $this->dispatch("actualizaComponente");
            $this->dispatch("modal", id:"modalProducto", estado:"hide");
            $this->dispatch("mensaje", texto:"Subproducto actualizado con éxito", icono:"success");

        }catch(\Exception $e)
        {

            $this->dispatch("mensaje", texto:"Se produjo un error: " . $e->getMessage() . " LINE: " . $e->getLine(), icono:"error");
        }
    }

    public function crear()
    {

        $this->validate($this->rules);

        try{

            Producto::create([
                "slug" => str_replace([" "], ["-"], strtolower($this->titulo)), 
                "titulo" => $this->titulo, 
                "activo" => $this->activo,
                "publico" => $this->publico,
                "subcategoria_id" => $this->subcategoriaId,
                "created_at" => NOW(),
                "updated_at" => NOW()
            ]);

            $this->reset(["titulo", "subcategoriaId", "publico", "activo"]);
            $this->dispatch("modal", id:"modalProducto", estado:"hide");
            $this->dispatch("actualizaComponente");
            $this->dispatch("mensaje", texto:"Producto creado con éxito", icono:"success");

        }catch(\Exception $e)
        {
            $msj = 'ERROR: ' . $e->getMessage() . ' LINE: ' . $e->getLine() . ' FILE: ' . $e->getFile();
            $this->dispatch("actualizaComponente");
            $this->dispatch("mensaje", texto:$msj, icono:"error");

        }

    }

    public function render()
    {

        $categorias = Categoria::orderBy("titulo", "asc")->get();

        $subcategorias = Subcategoria::when(!empty($this->categoriaIdFiltro), function($query){
            $query->whereHas("categoria", function($q) {
                $q->where("id", "=", $this->categoriaIdFiltro);
            });
        })
        ->orderBy("titulo", "asc")
        ->get();

        $productos = Producto::when(!empty($this->tituloProducto), function($query){
            $query->where("titulo", "LIKE", "%{$this->tituloProducto}%");
        })
        ->when(!empty($this->subcategoriaIdFiltro), function($query){
            $query->where("subcategoria_id", "=", $this->subcategoriaIdFiltro);
        })
        ->orderBy("id", "asc")
        ->get();
        
        return view('livewire.admin.producto.list-productos', compact('productos', 'categorias', 'subcategorias'));
    }
}
