<?php

namespace App\Livewire\Admin\Producto;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Subcategoria;
use App\Models\Subproducto;
use App\Models\SubproductosImagen;
use App\Models\SubproductosAtributo;
use Livewire\Attributes\Url;
use Livewire\Component;

class ListSubproductos extends Component
{

    #[Url(as: 't', except: '')]
    public string $tituloSubproducto = '';

    #[Url(as: 'p', except: NULL)]
    public ?int $productoIdFiltro = NULL;

    #[Url(as: 's', except: NULL)]    
    public ?int $subcategoriaIdFiltro = NULL;

    #[Url(as: 'c', except: NULL)]    
    public ?int $categoriaIdFiltro = NULL;    

    #[Url(as: 'cb', except: NULL)]    
    public ?string $codigoBarraFiltro = NULL;  

    public object $inventarioSubproductos;
    // public object $categorias;
    // public object $subcategorias;
    // public object $productos;
    public object $imagenes;
    public object $atributos;

    public string $accion = 'agregar';
    public string $accionImagen = 'agregar';
    public string $accionAtributo = 'agregar';

    public ?int $idSubproducto;
    public ?string $subtitulo;
    public ?int $precio;

    public ?int $precioCompra;
    public ?int $precioCompraNeto;

    public ?string $imagen;
    public ?string $tipo_venta;
    public ?string $descripcion;
    public ?int $productoId;
    public ?string $codigo_barra;
    public ?int $estadoId;
    public ?bool $publico;
    public ?bool $activo;

    public bool $editarImagenes = false;
    public bool $editarAtributos = false;

    public ?int $idImagen;
    public ?string $tituloImagen;
    public ?string $urlImagen;

    public ?int $idAtributo;
    public ?string $tituloAtributo;
    public ?string $valorAtributo;
    public ?string $tipoAtributo;

    public ?array $ids = [];
    public ?array $inventariosCantidades = [];

    protected $listeners = [
        'actualizaComponente' => 'boot'
    ];

    protected array $rules = [
        'codigo_barra' => ['required', 'min:10', 'max:40'],
        'subtitulo' => ['required', 'max:40'],
        'productoId' => ['required'],
        'precio' => ['required'],
        'tipo_venta' => ['required'],
        'imagen' => ['required', 'string', 'max:250'],
        'descripcion' => ['required', 'string', 'min:5', 'max:250'],
        'estadoId' => ['required'],
    ];  

    public function boot()
    {

    }

    public function editar(int $idSubproducto)
    {
        
        $this->resetValidation();

        $this->accion = "editar";
        $subproducto = Subproducto::find($idSubproducto);
        $this->idSubproducto = $idSubproducto;
        $this->codigo_barra = $subproducto->codigo_barra;
        $this->subtitulo = $subproducto->subtitulo;
        $this->precio = $subproducto->precio;
        $this->imagen = $subproducto->imagen;
        $this->descripcion = $subproducto->descripcion;
        $this->productoId = $subproducto->producto_id;
        $this->publico = $subproducto->publico;
        $this->estadoId = ($subproducto->estado_id === 1) ? 1 : 0;
        $this->dispatch("modal", id:"modalProducto", estado:"show");
    }

    public function actualizar()
    {

        $this->validate($this->rules);

        try{

            $subproducto = Subproducto::find($this->idSubproducto);

            $slugProducto = $subproducto->producto->slug;
            $slugSubproducto = $slugProducto . "-" . str_replace(" ", "-", $this->subtitulo);

            Subproducto::where("id", "=", $this->idSubproducto)
            ->update([
                "slug" => $slugSubproducto,
                "subtitulo" => $this->subtitulo,
                "codigo_barra" => $this->codigo_barra,
                "precio" => $this->precio,
                "imagen" => $this->imagen,
                "tipo_venta" => $this->tipo_venta,
                "descripcion" => $this->descripcion,
                "producto_id" => $this->productoId,
                "publico" => $this->publico,
                "activo" => ($this->estadoId === 1) ? true : false,                
                "estado_id" => ($this->estadoId === 1) ? $this->estadoId : 2,
                "updated_at" => NOW(),
            ]);

            $this->reset(["subtitulo", "codigo_barra", "precio", "imagen", "descripcion", "productoId", "publico", "estadoId"]);
            $this->dispatch("actualizaComponente");
            $this->dispatch("modal", id:"modalProducto", estado:"hide");
            $this->dispatch("mensaje", texto:"Subproducto actualizado con éxito", icono:"success");

        }catch(\Exception $e)
        {

            $this->dispatch("mensaje", texto:"Se produjo un error: " . $e->getMessage(), icono:"error");
        }
    }

    public function crear()
    {

        $this->validate($this->rules);

        try{

            Subproducto::create([
                "slug" => str_replace([" "], ["-"], strtolower($this->subtitulo)), 
                "codigo_barra" => $this->codigo_barra, 
                "subtitulo" => $this->subtitulo, 
                "precio" => $this->precio, 
                "imagen" => $this->imagen, 
                "tipo_venta" => $this->tipo_venta,
                "descripcion" => $this->descripcion, 
                "cantidad" => 0,
                "enstock" => false,
                "publico" => $this->publico,
                "activo" => true,
                "producto_id" => $this->productoId, 
                "estado_id" => ($this->estadoId === 1) ? $this->estadoId : 2, 
                "created_at" => NOW(), 
                "updated_at" => NOW()
            ]);

            $this->reset(["codigo_barra", "subtitulo", "precio", "imagen", "descripcion", "publico", "activo", "productoId", "estadoId"]);            
            $this->dispatch("actualizaComponente");
            $this->dispatch("modal", id:"modalProducto", estado:"hide");
            $this->dispatch("mensaje", texto:"Subproducto creado con éxito", icono:"success");

        }catch(\Exception $e)
        {
            $msj = 'ERROR: ' . $e->getMessage() . ' LINE: ' . $e->getLine() . ' FILE: ' . $e->getFile();
            $this->dispatch("actualizaComponente");
            $this->dispatch("mensaje", texto:$msj, icono:"error");

        }

    }

    public function eliminar(int $idSubproducto)
    {
        $this->dispatch("actualizaComponente");
        $this->dispatch("mensaje", texto:"Estado del subproducto $idSubproducto actualizado con éxito", icono:"success");
    }    

    //IMAGENES
    public function listarImagenes(int $idSubproducto)
    {
        $this->imagenes = SubproductosImagen::where("subproducto_id", "=", $idSubproducto)->orderBy("id", "ASC")->get();
        $this->idSubproducto = $idSubproducto;
        $this->dispatch("modal", id:"modalProductoImagenesEditar", estado:"hide");
        $this->dispatch("modal", id:"modalProductoImagenes", estado:"show");
    }

    public function editarImagen(int $idImagen)
    {
        $this->accionImagen = "editar";
        $this->resetValidation();
        $imagen = SubproductosImagen::find($idImagen);
        $this->idImagen = $imagen->id;
        $this->tituloImagen = $imagen->titulo;
        $this->urlImagen = $imagen->imagen;
        $this->dispatch("modal", id:"modalProductoImagenes", estado:"hide");
        $this->dispatch("modal", id:"modalProductoImagenesEditar", estado:"show");
    }    

    public function actualizarImagen()
    {

        $this->validate([
            'tituloImagen' => ['required', 'max:80'],
            'urlImagen' => ['required', 'string', 'max:255'],
        ]);

        try{

            SubproductosImagen::where("id", "=", $this->idImagen)
            ->update([
                "titulo" => $this->tituloImagen,
                "imagen" => $this->urlImagen,
                "updated_at" => NOW(),
            ]);

            $this->dispatch("modal", id:"modalProductoImagenesEditar", estado:"hide");
            $this->listarImagenes($this->idSubproducto);

        }catch(\Exception $e)
        {

            $this->dispatch("mensaje", texto:"Se produjo un error: " . $e->getMessage(), icono:"error");
        }
    }

    public function agregarImagen()
    {
        $this->resetValidation();
        $this->accionImagen = "agregar";
        $this->tituloImagen = NULL;
        $this->urlImagen = NULL;
        $this->dispatch("modal", id:"modalProductoImagenesEditar", estado:"show");
    }

    public function crearImagen()
    {
        $this->validate([
            'tituloImagen' => ['required', 'max:80'],
            'urlImagen' => ['required', 'string', 'max:255'],
        ]);
        SubproductosImagen::create([
            "titulo" => $this->tituloImagen,
            "imagen" => $this->urlImagen,
            "subproducto_id" => $this->idSubproducto,
            "created_at" => NOW(),
            "updated_at" => NOW(),
        ]);
        $this->dispatch("modal", id:"modalProductoImagenesEditar", estado:"hide");
        $this->listarImagenes($this->idSubproducto);
    }    

    //ATRIBUTOS
    public function listarAtributos(int $idSubproducto)
    {
        $this->atributos = SubproductosAtributo::where("subproducto_id", "=", $idSubproducto)->orderBy("id", "ASC")->get();
        $this->idSubproducto = $idSubproducto;
        $this->dispatch("modal", id:"modalProductoAtributosEditar", estado:"hide");
        $this->dispatch("modal", id:"modalProductoAtributos", estado:"show");
    }

    public function editarAtributo(int $idAtributo)
    {
        
        $this->resetValidation();
        $this->accionAtributo = "editar";
        $atributo = SubproductosAtributo::find($idAtributo);
        $this->idAtributo = $atributo->id;
        $this->tituloAtributo = $atributo->titulo;
        $this->valorAtributo = $atributo->valor;
        $this->tipoAtributo = $atributo->tipo;
        $this->dispatch("modal", id:"modalProductoAtributos", estado:"hide");
        $this->dispatch("modal", id:"modalProductoAtributosEditar", estado:"show");
    }        

    public function actualizarAtributo()
    {

        $this->validate([
            'tituloAtributo' => ['required', 'max:60'],
            'valorAtributo' => ['required', 'string', 'max:150'],
            'tipoAtributo' => ['required', 'string', 'max:255'],
        ]);

        try{

            SubproductosAtributo::where("id", "=", $this->idAtributo)
            ->update([
                "titulo" => $this->tituloAtributo,
                "valor" => $this->valorAtributo,
                "tipo" => $this->tipoAtributo,
                "updated_at" => NOW(),
            ]);

            $this->dispatch("modal", id:"modalProductoAtributosEditar", estado:"hide");
            $this->listarAtributos($this->idAtributo);

        }catch(\Exception $e)
        {

            $this->dispatch("mensaje", texto:"Se produjo un error: " . $e->getMessage(), icono:"error");
        }
    }      

    public function agregarAtributo()
    {
        $this->resetValidation();
        $this->accionAtributo = "agregar";
        $this->tituloAtributo = NULL;
        $this->valorAtributo = NULL;
        $this->tipoAtributo = NULL;
        $this->dispatch("modal", id:"modalProductoAtributosEditar", estado:"show");
    }

    public function crearAtributo()
    {
        $this->validate([
            'tituloAtributo' => ['required', 'max:60'],
            'valorAtributo' => ['required', 'string', 'max:150'],
            'tipoAtributo' => ['required', 'string', 'max:255'],
        ]);
        SubproductosAtributo::create([
            "titulo" => $this->tituloAtributo,
            "valor" => $this->valorAtributo,
            "tipo" => $this->tipoAtributo,
            "subproducto_id" => $this->idSubproducto,
            "created_at" => NOW(),
            "updated_at" => NOW(),
        ]);
        $this->dispatch("modal", id:"modalProductoAtributosEditar", estado:"hide");
        $this->listarAtributos($this->idSubproducto);
    }
     

    //INVENTARIO
    public function formInventario()
    {
        $seleccionIds = [];

        if(count($this->ids) === 0)
        {

            $this->dispatch("mensaje", texto:"Debes seleccionar a lo menos 1 subproducto", icono:"error");
            
        }else{

            foreach($this->ids as $id => $estado)
            {
                if($estado)
                {
                    $seleccionIds[] = $id;
                }
            }

            $this->inventarioSubproductos = Subproducto::with(['estado'])->whereIn("id", $seleccionIds)->orderBy("id", "asc")->get();

            foreach($this->inventarioSubproductos as $inventarioSubproducto)
            {
                $this->inventariosCantidades[$inventarioSubproducto->id] = $inventarioSubproducto->cantidad;
            }
            $this->dispatch("modal", id:"modalProductoInventario", estado:"show");

        }

    }

    public function actualizarInventario()
    {

        foreach($this->inventariosCantidades as $idSubproducto => $nuevaCantidad)
        {
            Subproducto::where("id", "=", $idSubproducto)->update(["cantidad" => $nuevaCantidad, "updated_at" => NOW()]);
        }

        $this->reset(['inventariosCantidades']);
        $this->dispatch("actualizaComponente");
        $this->dispatch("modal", id:"modalProductoInventario", estado:"hide");
        $this->dispatch("mensaje", texto:"Inventario de subproductos actualizado con éxito", icono:"success");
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

        $productos = Producto::when(!empty($this->subcategoriaIdFiltro), function($query){
                        $query->whereHas("subcategoria", function($q) {
                            $q->where("id", "=", $this->subcategoriaIdFiltro);
                        });
                    })
                    ->orderBy("titulo", "asc")->get();
        
        $subproductos = Subproducto::with(['estado'])
                    ->when(!empty($this->tituloSubproducto), function($query){
                        $query->where("subtitulo", "LIKE", "%{$this->tituloSubproducto}%");
                        $query->orWhereRelation("producto", "titulo", "LIKE", "%{$this->tituloSubproducto}%");
                    })
                    ->when(!empty($this->productoIdFiltro), function($query){
                        $query->where("producto_id", "=", $this->productoIdFiltro);
                    })
                    ->when(!empty($this->codigoBarraFiltro), function($query){
                        $query->where("codigo_barra", "LIKE", "%{$this->codigoBarraFiltro}%");
                    })
                    ->when(!empty($this->categoriaIdFiltro), function($query){
                        $query->whereHas("producto.subcategoria.categoria", function($q) {
                            $q->where("id", "=", $this->categoriaIdFiltro);
                        });
                    })
                    ->when(!empty($this->subcategoriaIdFiltro), function($query){
                        $query->whereHas("producto.subcategoria", function($q) {
                            $q->where("id", "=", $this->subcategoriaIdFiltro);
                        });
                    })
                    ->orderBy("id", "asc")
                    ->get();

        return view('livewire.admin.producto.list-subproductos', compact('subproductos', 'categorias', 'subcategorias', 'productos'));
    }
}
