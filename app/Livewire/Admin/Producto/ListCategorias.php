<?php

namespace App\Livewire\Admin\Producto;

use App\Models\Categoria;
use Livewire\Attributes\Url;
use Livewire\Component;

class ListCategorias extends Component
{
    
    #[Url(as: 'c', except: '')]
    public string $tituloCategoria = '';

    public string $accion = 'agregar';
    public int $idCategoria;
    public string $titulo;
    public string $imagen;
    public bool $publico = false;
    public bool $activo;

    protected $listeners = [
        'actualizaComponente' => 'mount'
    ];

    protected array $rules = [
        'titulo' => ['required', 'max:40'],
        'imagen' => ['required', 'string', 'max:250'],
    ];  

    public function mount()
    {

    }
    
    public function crear()
    {

        $this->validate($this->rules);

        try{

            Categoria::create([
                "slug" => str_replace([" "], ["-"], strtolower($this->titulo)), 
                "titulo" => $this->titulo, 
                "imagen" => $this->imagen, 
                "publico" => $this->publico,
                "activo" => $this->activo,
                "created_at" => NOW(), 
                "updated_at" => NOW()
            ]);

            $this->reset(["titulo", "imagen", "publico"]);
            $this->dispatch("modal", id:"modalCategoria", estado:"hide");
            $this->dispatch("actualizaComponente");
            $this->dispatch("mensaje", texto:"Categoría creada con éxito", icono:"success");

        }catch(\Exception $e)
        {
            $msj = 'ERROR: ' . $e->getMessage() . ' LINE: ' . $e->getLine() . ' FILE: ' . $e->getFile();
            $this->dispatch("actualizaComponente");
            $this->dispatch("mensaje", texto:$msj, icono:"error");

        }

    }

    public function editar(int $idCategoria)
    {
        $this->resetValidation();
        $this->accion = "editar";
        $categoria = Categoria::find($idCategoria);
        $this->idCategoria = $idCategoria;
        $this->titulo = $categoria->titulo;
        $this->imagen = $categoria->imagen;
        $this->publico = $categoria->publico;
        $this->activo = $categoria->activo;
        $this->dispatch("modal", id:"modalCategoria", estado:"show");
    }

    public function actualizar()
    {

        $this->validate($this->rules);

        try{

            Categoria::where("id", "=", $this->idCategoria)
            ->update([
                "slug" => str_replace([" "], ["-"], strtolower($this->titulo)),
                "titulo" => $this->titulo,
                "imagen" => $this->imagen,
                "publico" => $this->publico,
                "activo" => $this->activo,
                "updated_at" => NOW(),
            ]);

            $this->reset(["titulo", "imagen", "publico", "activo"]);
            $this->dispatch("actualizaComponente");
            $this->dispatch("modal", id:"modalCategoria", estado:"hide");
            $this->dispatch("mensaje", texto:"Categoría actualizada con éxito", icono:"success");

        }catch(\Exception $e)
        {
            $msj = 'ERROR: ' . $e->getMessage() . ' LINE: ' . $e->getLine() . ' FILE: ' . $e->getFile();
            $this->dispatch("actualizaComponente");
            $this->dispatch("mensaje", texto:$msj, icono:"error");
        }
    }

    public function render()
    {
        $categorias = Categoria::when(!empty($this->tituloCategoria), function($query){
            $query->where("titulo", "LIKE", "%{$this->tituloCategoria}%");
        })->orderBy("id", "asc")->get();

        return view('livewire.admin.producto.list-categorias', compact('categorias'));
    }
}
