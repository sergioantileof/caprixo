<?php

namespace App\Livewire\Admin\Producto;

use App\Models\Categoria;
use App\Models\Subcategoria;
use Livewire\Attributes\Url;
use Livewire\Component;

class ListSubcategorias extends Component
{

    #[Url(as: 's', except: '')]
    public string $tituloSubcategoria = '';

    #[Url(as: 'c', except: NULL)]
    public ?int $categoriaIdFiltro = NULL;

    public string $accion = 'agregar';
    public object $categorias;
    public int $idSubcategoria;
    public string $titulo;
    public string $imagen;
    public string $descripcion;
    public bool $publico;
    public bool $activo;
    public int $categoriaId;

    protected $listeners = [
        'actualizaComponente' => 'boot'
    ];

    protected array $rules = [
        'titulo' => ['required', 'max:40'],
        'imagen' => ['required', 'string', 'max:250'],
        'descripcion' => ['required', 'max:256'],
        'activo' => ['required'],
        'categoriaId' => ['required'],
    ];

    public function boot()
    {
        $this->categorias = Categoria::orderBy("id", "asc")->get();
    }

    public function crear()
    {

        $this->validate($this->rules);

        try{

            Subcategoria::create([
                "titulo" => $this->titulo, 
                "slug" => str_replace([" "], ["-"], strtolower($this->titulo)), 
                "imagen" => $this->imagen,
                "descripcion" => $this->descripcion, 
                "publico" => $this->publico,
                "activo" => $this->activo,
                "categoria_id" => $this->categoriaId,
                "created_at" => NOW(), 
                "updated_at" => NOW()
            ]);

            $this->reset(["titulo", "imagen", "descripcion", "publico", "activo", "categoriaId"]);
            $this->dispatch("modal", id:"modalSubcategoria", estado:"hide");
            $this->dispatch("actualizaComponente");
            $this->dispatch("mensaje", texto:"Subcategoría creada con éxito", icono:"success");

        }catch(\Exception $e)
        {
            $msj = 'ERROR: ' . $e->getMessage() . ' LINE: ' . $e->getLine() . ' FILE: ' . $e->getFile();
            $this->dispatch("actualizaComponente");
            $this->dispatch("mensaje", texto:$msj, icono:"error");

        }

    }

    public function editar(int $idSubcategoria)
    {
        $this->resetValidation();
        $this->accion = "editar";
        $subcategoria = Subcategoria::find($idSubcategoria);
        $this->idSubcategoria = $idSubcategoria;
        $this->titulo = $subcategoria->titulo;
        $this->imagen = $subcategoria->imagen;
        $this->descripcion = $subcategoria->descripcion;
        $this->publico = $subcategoria->publico;
        $this->activo = $subcategoria->activo;
        $this->categoriaId = $subcategoria->categoria_id;
        $this->dispatch("modal", id:"modalSubcategoria", estado:"show");
    }

    public function actualizar()
    {

        $this->validate($this->rules);

        try{

            Subcategoria::where("id", "=", $this->idSubcategoria)
            ->update([
                "titulo" => $this->titulo, 
                "slug" => str_replace([" "], ["-"], strtolower($this->titulo)), 
                "imagen" => $this->imagen,
                "descripcion" => $this->descripcion,
                "publico" => $this->publico, 
                "activo" => $this->activo,
                "categoria_id" => $this->categoriaId,
                "updated_at" => NOW()
            ]);

            $this->reset(["titulo", "imagen", "descripcion", "publico", "activo", "categoriaId"]);
            $this->dispatch("actualizaComponente");
            $this->dispatch("modal", id:"modalSubcategoria", estado:"hide");
            $this->dispatch("mensaje", texto:"Subcategoría actualizada con éxito", icono:"success");

        }catch(\Exception $e)
        {
            $msj = 'ERROR: ' . $e->getMessage() . ' LINE: ' . $e->getLine() . ' FILE: ' . $e->getFile();
            $this->dispatch("actualizaComponente");
            $this->dispatch("mensaje", texto:$msj, icono:"error");
        }
    }

    public function render()
    {
        $subcategorias = Subcategoria::when(!empty($this->tituloSubcategoria), function($query){
            $query->where("titulo", "LIKE", "%{$this->tituloSubcategoria}%");
        })
        ->when(!empty($this->categoriaIdFiltro), function($query){
            $query->where("categoria_id", "=", $this->categoriaIdFiltro);
        })
        ->orderBy("id", "asc")
        ->get();

        return view('livewire.admin.producto.list-subcategorias', compact('subcategorias'));
    }
}
