<?php

namespace App\Livewire\Admin\Compra;

use App\Models\ComprasEncabezado;
use App\Models\ComprasProducto;
use App\Models\Proveedor;
use App\Models\Subproducto;
use App\Models\User;
use Livewire\Attributes\Url;
use Livewire\Component;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Recepcion extends Component
{

    #[Url(as: 'tr', except: 'C')]
    public string $tipoRegistro = 'C';

    #[Url(as: 'fv', except: '')]
    public string $fechaCompra = '';

    #[Url(as: 'mb', except: 'codigo')]    
    public string $metodoBusqueda = 'codigo';

    public ?int $numeroDocumento;
    public ?string $tipoDocumento;
    
    public ?int $proveedorId = NULL;
    public object $proveedores;
    public object $users;
    public object $pedidos;
    public object $subproductos;
    public object $subcategorias;

    public object $productos;

    public ?object $pedidoProductos;
    public ?object $pedidoEncabezado;
    public ?int $subtotalPedido;
    public ?int $totalPedido;
    public ?int $compraEstadoId;
    public ?int $pedidoId;
    public ?string $pedidoMedioPago;

    public ?int $clienteId = NULL;

    public ?int $userId;
    public string $medioPago = 'credito';

    public ?array $subproductoIds;
    public ?array $cantidades;

    //caja
    public ?int $netoTotal = 0;
    public ?int $ivaTotal = 0;
    public ?int $brutoTotal = 0;

    public string $codigoBarra;
    public Collection|array $cartCaja = [];

    public int $totalProductos;
    public ?string $productoNombre;

    //Creación de cliente (users)
    public ?string $titulo;
    public ?string $rut;

    protected $listeners = [
        'actualizaComponente' => 'mount'
    ];

    public function mount()
    {

        $this->userId = Auth::user()->id;
        $this->fechaCompra = date("Y-m-d");
        $this->cartCaja = collect()->empty();
    }

    public function boot()
    {
        $this->users = User::orderBy("id", "desc")->get();
        $this->subproductos = Subproducto::where("activo", true)->orderBy("id", "desc")->get();
        $this->proveedores = Proveedor::orderBy("titulo", "asc")->get();
        $this->compraEstadoId = ($this->tipoRegistro === 'C') ? 8 : 3;
    }

    public function asignaMedioPago(string $medio)
    {
        $this->medioPago = $medio;
    }    

    public function agregarCompra()
    {

        $this->crearRecepcionCompra($this->cartCaja);
        
        $this->reset(['cartCaja', 'totalProductos', 'netoTotal', 'ivaTotal', 'brutoTotal']);

        //$this->reset(['cartCaja', 'proveedorId', 'fechaCompra', 'numeroDocumento', 'tipoDocumento', 'medioPago']);

        $this->dispatch("actualizaComponente");
        $this->dispatch("mensaje", texto:"Recepción creada exitosamente.", icono:"success");
    }

    public function resetearCompra()
    {
        $this->reset(['cartCaja']);
        $this->dispatch("actualizaComponente");

    }   
    
    public function eliminarProducto(int $subproductoId)
    {

        $existe = $this->cartCaja->has($subproductoId);
        if($existe === true)
        {
            $this->cartCaja->forget($subproductoId);
        }

        $this->totalProductos = $this->cartCaja->sum("cantidad");   
        $this->netoTotal = $this->cartCaja->sum("neto");
        $this->ivaTotal = $this->cartCaja->sum("iva");
        $this->brutoTotal = $this->cartCaja->sum("bruto");

    }

    public function buscarProductoCodigoBarra()
    {
        $subproducto = Subproducto::where("codigo_barra", "=", $this->codigoBarra)->first();

        if(!empty($subproducto))
        {
            
            $subproductoId = $subproducto->id;
            $existe = $this->cartCaja->has($subproducto->id);

            if($existe === true)
            {

                $this->cartCaja->transform(function ($cart, $key) use($subproductoId) {

                    if($key === $subproductoId)
                    {
                        $c = $cart['cantidad'] + 1;
                        $p = $cart['precio'];

                        $neto = $c * $p;
                        $iva = $neto * 0.19;
                        $bruto = $neto + $iva; 

                        $cart['cantidad'] = $c;
                        $cart['neto'] = $neto;
                        $cart['iva'] = $iva;
                        $cart['bruto'] = $bruto;
                    
                    }

                    return $cart;

                });
                
            }else{

                $this->cartCaja[$subproducto->id] = collect([
                    "subproductoId" => $subproducto->id,
                    "imagen" => $subproducto->imagen,
                    "subtitulo" => ucwords($subproducto->producto->titulo . ' ' . $subproducto->subtitulo),
                    "precio" => NULL,
                    "cantidad" => NULL,
                    "neto" => 0,
                    "iva" => 0,
                    "bruto" => 0,
                ]);

            }

        }else
        {

            $this->dispatch("alerta", titulo:"Código de barra {$this->codigoBarra} no está asociado a un producto.", icono:"error");

        }

        $this->totalProductos = $this->cartCaja->sum("cantidad");   
        $this->netoTotal = $this->cartCaja->sum("neto");
        $this->ivaTotal = $this->cartCaja->sum("iva");
        $this->brutoTotal = $this->cartCaja->sum("bruto"); 
        $this->reset(['codigoBarra']);
    }

    public function recalcularCarroCompras()
    {

        $this->cartCaja = $this->cartCaja->map(function ($cart){


            $c = $cart['cantidad'];
            $p = $cart['precio'];
            $neto = round($c * $p, 0);
            $iva = round($neto * 0.19, 0);
            $bruto = round($neto + $iva, 0); 

            $cart['cantidad'] = $c;
            $cart['neto'] = $neto;
            $cart['iva'] = $iva;
            $cart['bruto'] = $bruto; 

            return $cart;
                   
        });

        $this->totalProductos = $this->cartCaja->sum("cantidad");   
        $this->netoTotal = $this->cartCaja->sum("neto");
        $this->ivaTotal = $this->cartCaja->sum("iva");
        $this->brutoTotal = $this->cartCaja->sum("bruto");

    }

    public function crearRecepcionCompra(object $carts)
    {

        $cantidad = $this->cartCaja->sum("cantidad");   
        $netoTotal = $this->cartCaja->sum("neto");
        $ivaTotal = $this->cartCaja->sum("iva");
        $brutoTotal = $this->cartCaja->sum("bruto");

        $createdAt = $this->fechaCompra . date(" H:i:s");
    
        //$this->proveedorId = 1;
        $com = ComprasEncabezado::where("numero_documento", "=", $this->numeroDocumento)->where("tipo_documento", "=", $this->tipoDocumento)->where("proveedor_id", "=", 1)->first();
    
        
        if(empty($com))
        {
        
            //Crear pedido encabezado
            $compra = ComprasEncabezado::create([
                "medio_pago" => $this->medioPago,
                "fecha" => $this->fechaCompra,
                "tipo_documento" => $this->tipoDocumento,
                "numero_documento" => $this->numeroDocumento,
                "total" => $brutoTotal,
                "cantidad" => $cantidad,
                "user_id" => $this->userId,
                "estado_id" => $this->compraEstadoId,
                "created_at" => $createdAt,
                "updated_at" => $createdAt,
                "proveedor_id" => 1,
                "iva" => $ivaTotal,
                "neto" => $netoTotal,
            ]);

            $compraId = $compra->id;

        }else
        {
            $compraId = $com->id;
        }

        //Crear pedido productos
        foreach($carts as $idProducto => $product)
        {

            $precio = $product["precio"];
            $cantidad = $product["cantidad"];
            $neto = $product["neto"];
            $iva = $product["iva"];
            $bruto = $product["bruto"];
            $margenPorcentaje = 0.35;
            $precioVenta = round($precio / (1 - $margenPorcentaje), 0);

            ComprasProducto::create([
                "precio_unitario" => $precio,
                "margen_porcentaje" => $margenPorcentaje,
                "precio_venta" => $precioVenta,
                "cantidad" => $cantidad,
                "iva" => $iva,
                "neto" => $neto,
                "total" => $bruto,
                "subproducto_id" => $idProducto,
                "compra_id" => $compraId,
                "user_id" => $this->userId,
                "estado_id" => $this->compraEstadoId,
                "created_at" => $createdAt,
                "updated_at" => $createdAt,
            ]);
        }

    }

    public function cambiarModoBusqueda(string $modo)
    {
        $this->metodoBusqueda = $modo;
    }

    public function buscarProductoNombre()
    {

        $palabras = explode(" ", strtolower(trim($this->productoNombre)));
        $matrizA = [];
        $matrizB = [];

        foreach($palabras as $i => $palabra)
        {
            $matrizA[$i] = [DB::Raw("LOWER(subtitulo)"), "LIKE", "%".$palabra."%"];
            $matrizB[$i] = [DB::Raw("LOWER(titulo)"), "LIKE", "%".$palabra."%"];
        }

        $this->productos = Subproducto::orWhere($matrizA)->orWhereRelation("producto", $matrizB)->get();

        if($this->productos->count() === 0)
        {
            $this->dispatch("alerta", titulo:"Producto {$this->productoNombre} no fue encontrado.", icono:"error");
        }
    }

    public function agregarProducto(int $subproductoId)
    {
        $subproducto = Subproducto::where("id", "=", $subproductoId)->first();

        if(!empty($subproducto))
        {
            
            $subproductoId = $subproducto->id;
            $existe = $this->cartCaja->has($subproducto->id);

            if($existe === true)
            {

                $this->cartCaja->transform(function ($cart, $key) use($subproductoId) {

                    if($key === $subproductoId)
                    {
                        $c = $cart['cantidad'] + 1;
                        $p = $cart['precio'];

                        $neto = $c * $p;
                        $iva = $neto * 0.19;
                        $bruto = $neto + $iva; 

                        $cart['cantidad'] = $c;
                        $cart['neto'] = $neto;
                        $cart['iva'] = $iva;
                        $cart['bruto'] = $bruto;                    
                    
                    }

                    return $cart;

                });
                
            }else{

                $this->cartCaja[$subproducto->id] = collect([
                    "subproductoId" => $subproducto->id,
                    "imagen" => $subproducto->imagen,
                    "subtitulo" => ucwords($subproducto->producto->titulo . ' ' . $subproducto->subtitulo),
                    "precio" => NULL,
                    "cantidad" => NULL,
                    "neto" => 0,
                    "iva" => 0,
                    "bruto" => 0,
                ]);

            }

        }else
        {

            $this->dispatch("alerta", titulo:"Código de barra {$this->codigoBarra} no está asociado a un producto.", icono:"error");

        }

        $this->reset(['productos', 'productoNombre']);
        $this->totalProductos = $this->cartCaja->sum("cantidad");   
        $this->netoTotal = $this->cartCaja->sum("neto");
        $this->ivaTotal = $this->cartCaja->sum("iva");
        $this->brutoTotal = $this->cartCaja->sum("bruto");

    }

    public function crearCliente()
    {
        $this->validate([
            'name' => ['required','string','max:60'],
            'lastname' => ['required','string','max:60'],
            'email' => ['required','string','email','max:255','unique:users'],
        ]);

        $codigo = Str::uuid()->toString();

        User::create([
            'codigo' => $codigo,
            'name' => $this->name,
            'lastname' => $this->lastname,
            'email' => $this->email,
            'celular' => $this->celular,
            'password' => Hash::make(date("Ymd")),
        ]);

        $this->reset(['name', 'lastname', 'email', 'celular']);
        $this->dispatch("actualizaComponente");
        $this->dispatch("modal", id:"modalCliente", estado:"hide");
        $this->dispatch("mensaje", texto:"Cliente creado exitosamente", icono:"success");
    }

    public function render()
    {
        return view('livewire.admin.compra.recepcion');
    }

}
