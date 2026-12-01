<?php

namespace App\Livewire\Admin\Pedido;

use App\Models\Pago;
use App\Models\PedidoEncabezado;
use App\Models\PedidoProducto;
use App\Models\Subcategoria;
use App\Models\Subproducto;
use App\Models\User;
use App\Services\CajaService;
use App\Services\TextosService;
use DomainException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CajaPedidos extends Component
{

    #[Url(as: 'tr', except: 'C')]
    public string $tipoRegistro = 'C';

    #[Url(as: 'te', except: 'presencial')]    
    public ?string $tipoEntrega = 'presencial';

    #[Url(as: 'fv', except: '')]
    public string $fechaVenta = '';

    #[Url(as: 'mb', except: '')]
    public string $metodoBusqueda = 'nombre';
    
    public object $users;
    public object $pedidos;
    public object $subproductos;
    public object $subcategorias;

    public object $productos;

    public ?object $pedidoProductos;
    public ?object $pedidoEncabezado;
    public ?int $subtotalPedido;
    public ?int $totalPedido;
    public ?int $pedidoEstadoId;
    public ?int $pedidoId;
    public ?string $pedidoMedioPago;

    public ?int $clienteId = NULL;

    public ?int $userId;

    /** Caja abierta del usuario logueado (null = no puede registrar ventas). */
    public ?int $cajaId = null;
    public string $medioPago = 'efectivo';

    public ?array $subproductoIds;
    public ?array $cantidades;

    //caja
    public ?int $subtotal = 0;
    public ?int $total = 0;
    public ?int $totalDescuento = 0;
    public ?string $montoRecibido = "";
    public ?int $vuelto = NULL;

    public ?string $codigoBarra = NULL;
    public ?string $codigoAutorizacion = NULL;

    public Collection $cartCaja;
    //public ?Collection $cartCaja;

    public string $factorDescuento = 'porcentaje';
    public int|string|null $valorDescuento = NULL;

    public int $valorEfectivo;
    public int $totalProductos;

    public ?string $productoNombre;

    //Creación de cliente (users)
    public ?string $name;
    public ?string $lastname;
    public ?string $email;
    public ?string $celular = NULL;

    //Resumen de ventas por fecha
    public object $resumenDetallesVentas;
    public object $resumenVentas;
    public object $resumenRecaudaciones;

    protected $listeners = [
        'actualizaComponente' => 'mount',
        'cajaCambiada' => 'sincronizarCaja',
    ];

    public function mount()
    {
        $this->userId = Auth::user()->id;
        $this->fechaVenta = date("Y-m-d");
        //$this->cartCaja = collect()->empty();
        $this->cartCaja = new Collection();
    }

    public function sincronizarCaja(): void
    {
        $this->cajaId = app(CajaService::class)->abiertaDe((int) Auth::id())?->id;
    }

    public function boot()
    {
        $this->sincronizarCaja();
        $this->pedidos = PedidoEncabezado::orderBy("id", "desc")->get();
        $this->users = User::orderBy("id", "desc")->get();
        $this->subproductos = Subproducto::where("activo", true)->orderBy("id", "desc")->get();
        $this->subcategorias = Subcategoria::where("activo", true)->orderBy("id", "desc")->get();
        $this->pedidoEstadoId = ($this->tipoRegistro === 'C') ? 8 : 3;        
    }

    public function asignaMetodoDescuento(string $metodo)
    {
        $this->factorDescuento = $metodo;
    }

    public function asignaMedioPago(string $medio)
    {
        $this->vuelto = NULL;
        $this->montoRecibido = 0; 
        $this->medioPago = $medio;
    }    

    public function aplicarDescuento()
    {

            $factor = NULL;            
            
            if($this->factorDescuento === 'porcentaje')
            {
                
                $factor = ($this->valorDescuento/100); 

            }elseif($this->factorDescuento === 'monto')
            {

                $factor = ( ($this->valorDescuento / $this->total) );

            }

            $this->cartCaja = $this->cartCaja->map(function ($cart, $id) use($factor){

                $factorDescuento = $cart['factor'];

                if(empty($factorDescuento))
                {

                    $precio = $cart['precio'];
                    $precio_real = $cart['precio_real'];
                    $cantidad = $cart['cantidad'];
                    $subtotal = $cart['subtotal'];
                    $total = $cart['total'];
                    $descuento = $total * $factor; 
                    $nuevoTotal = $subtotal - $descuento;
                    
                    $cart['precio'] = round($precio - ($precio * $factor), 0);
                    $cart['tasa'] = $factor;
                    $cart['factor'] = $this->factorDescuento;
                    $cart['descuento'] = round($subtotal - $nuevoTotal, 0);
                    $cart['total'] = round($nuevoTotal, 0);
                    
                }

                return $cart;

            });
            
            
        $this->reset(['vuelto', 'montoRecibido', 'factorDescuento', 'valorDescuento']);

        $this->subtotal = $this->cartCaja->sum("subtotal");
        $this->total = $this->cartCaja->sum("total");
        $this->totalDescuento = $this->cartCaja->sum("descuento");
        $this->totalProductos = $this->cartCaja->sum("cantidad");        

    }

    public function eliminarDescuento()
    {

            $this->cartCaja = $this->cartCaja->map(function ($cart){
                $precio = $cart['precio_real'];
                $cantidad = $cart['cantidad'];
                
                $cart['precio'] = $precio;
                $cart['tasa'] = NULL;
                $cart['factor'] = NULL;
                $cart['descuento'] = NULL;
                $cart['subtotal'] = round($precio * $cantidad, 0);
                $cart['total'] = round($precio * $cantidad, 0);

                return $cart;
            });
            
            
        $this->reset(['vuelto', 'montoRecibido', 'factorDescuento', 'valorDescuento']);

        $this->subtotal = $this->cartCaja->sum("subtotal");
        $this->total = $this->cartCaja->sum("total");
        $this->totalDescuento = $this->cartCaja->sum("descuento");
        $this->totalProductos = $this->cartCaja->sum("cantidad");        

    }

    public function agregarCompra()
    {

        $total = $this->cartCaja->sum("total");

        if($total === 0)
        {

            $this->dispatch("mensaje", texto:"No existen productos para registrar una venta.", icono:"error");

        }else{

            if ($this->tipoRegistro === 'C' && !app(CajaService::class)->abiertaDe((int) Auth::id())) {
                $this->sincronizarCaja();
                $this->dispatch("mensaje", texto:"Debes abrir tu caja antes de registrar ventas.", icono:"error");
                return;
            }

            try {
                DB::transaction(fn () => $this->crearPedidoCompra($this->cartCaja));
            } catch (DomainException $e) {
                $this->dispatch("mensaje", texto:$e->getMessage(), icono:"error");
                return;
            }

            $this->cartCaja = collect()->empty();
            $this->reset(['factorDescuento', 'valorDescuento', 'vuelto', 'montoRecibido', 'clienteId', 'subtotal', 'total', 'pedidoEstadoId', 'medioPago', 'totalDescuento', 'codigoAutorizacion']);
            $this->dispatch("actualizaComponente");
            $this->dispatch("ventaRegistrada");
            $this->dispatch("mensaje", texto:"Pedido creado exitosamente.", icono:"success");

        }

    
    }

    public function resetearCompra()
    {
        $this->cartCaja = collect()->empty();
        $this->reset(['factorDescuento', 'valorDescuento', 'vuelto', 'montoRecibido', 'clienteId', 'subtotal', 'total', 'pedidoEstadoId', 'medioPago', 'totalDescuento']);
        $this->dispatch("actualizaComponente");

    }   
    
    public function calcularVuelto()
    {
        if(empty($this->montoRecibido) || ($this->montoRecibido === 0))
        {
            $this->vuelto = NULL;
            $this->montoRecibido = 0;            
        }else{
            $this->vuelto = $this->montoRecibido - $this->total;

            if($this->vuelto < 0)
            {
                $this->vuelto = NULL;
                $this->montoRecibido = 0;
                $this->dispatch("alerta", titulo:"Monto recido no cubre el total de la compra.", icono:"error");
            }

        }
    }

    public function eliminarProducto(int $subproductoId)
    {

        $existe = $this->cartCaja->has($subproductoId);
        if($existe === true)
        {
            $this->cartCaja->forget($subproductoId);
        }

        $this->subtotal = $this->cartCaja->sum("subtotal");
        $this->total = $this->cartCaja->sum("total");
        $this->totalDescuento = $this->cartCaja->sum("descuento");
        $this->totalProductos = $this->cartCaja->sum("cantidad"); 

    }

    public function buscarProductoCodigoBarra()
    {

        $subproducto = Subproducto::where("codigo_barra", "LIKE", "%".trim(strtolower($this->codigoBarra))."%")->first();

        if(!empty($subproducto))
        {
            
            $subproductoId = $subproducto->id;
            $existe = $this->cartCaja->has($subproducto->id);

            if($existe === true)
            {

                $this->cartCaja->transform(function ($cart, $key) use($subproductoId) {

                    if($key === $subproductoId)
                    {
                        // $c = $cart['cantidad'] + 1;
                        // $p = $cart['precio'];
                        // $cart['cantidad'] = $c;
                        // $cart['subtotal'] =  $c * $p;
                        // $cart['total'] = $c * $p;   
                        
                        $c = $cart['cantidad'] + 1;
                        $p = $cart['precio'];
                        $pr = $cart['precio_real'];
                        $d = $cart['descuento'];

                        $subtotal = $c * $pr;
                        $total = $c * $p;

                        $cart['cantidad'] = $c;
                        $cart['subtotal'] = $subtotal;
                        $cart['total'] = $total;
                        $cart['descuento'] = $subtotal - $total;
                    
                    
                    }

                    return $cart;

                });
                
            }else{

                $this->cartCaja[$subproducto->id] = collect([
                    "subproductoId" => $subproducto->id,
                    "imagen" => $subproducto->imagen,
                    // ucwords($subproducto->producto->titulo . ' ' . $subproducto->subtitulo)
                    "subtitulo" => TextosService::generaTitulo(NULL, NULL, $subproducto->producto->titulo, $subproducto->subtitulo),
                    "precio" => $subproducto->precio,
                    "precio_real" => $subproducto->precio,
                    "descuento" => 0,
                    "factor" => NULL,
                    "tasa" => NULL,
                    "cantidad" => 1,
                    "subtotal" => $subproducto->precio * 1,
                    "total" => $subproducto->precio * 1,
                    "stock" => $subproducto->cantidad,
                    "tipo_venta" => $subproducto->tipo_venta,
                ]);

            }

        }else
        {

            $this->dispatch("alerta", titulo:"Código de barra {$this->codigoBarra} no está asociado a un producto.", icono:"error");

        }

        $this->reset(['vuelto', 'montoRecibido']);
        $this->subtotal = $this->cartCaja->sum("subtotal");
        $this->total = $this->cartCaja->sum("total");
        $this->totalDescuento = $this->cartCaja->sum("descuento");
        $this->totalProductos = $this->cartCaja->sum("cantidad");   

        $this->reset(['codigoBarra']);
    }

    public function modificarPrecio(int $id)
    {

        $this->cartCaja = $this->cartCaja->map(function ($cart) use($id){
            if($cart['subproductoId'] === $id)
            {
                $c = 1;
                $p = $cart['precio'];
                $pr = $p;
                $subtotal = $c * $pr;
                $total = $c * $p;

                $cart['subtotal'] = $subtotal;
                $cart['total'] = $total;
                $cart['descuento'] = $subtotal - $total;
            }
            return $cart;                
        });

        $this->reset(['vuelto', 'montoRecibido']);

        $this->subtotal = $this->cartCaja->sum("subtotal");
        $this->total = $this->cartCaja->sum("total");
        $this->totalDescuento = $this->cartCaja->sum("descuento");
        $this->totalProductos = $this->cartCaja->sum("cantidad");   
    }

    public function modificarCantidadPrecio(int $id)
    {

        $this->cartCaja = $this->cartCaja->map(function ($cart) use($id){
            if($cart['subproductoId'] === $id)
            {
                $c = $cart['cantidad'];
                $p = $cart['precio'];
                $pr = $p;
                $subtotal = $c * $pr;
                $total = $c * $p;

                $cart['subtotal'] = $subtotal;
                $cart['total'] = $total;
                $cart['descuento'] = $subtotal - $total;
            }
            return $cart;                
        });

        $this->reset(['vuelto', 'montoRecibido']);

        $this->subtotal = $this->cartCaja->sum("subtotal");
        $this->total = $this->cartCaja->sum("total");
        $this->totalDescuento = $this->cartCaja->sum("descuento");
        $this->totalProductos = $this->cartCaja->sum("cantidad");   
    }

    public function buscarProductoNombre()
    {

        $palabras = explode(" ", strtolower(trim($this->productoNombre)));
        $matrizA = [];
        $matrizB = [];

        foreach($palabras as $i => $palabra)
        {
            $productoString = strtolower(trim($palabra));
            $matrizA[$i] = [DB::Raw("LOWER(subtitulo)"), "LIKE", "%".$productoString."%"];
            $matrizB[$i] = [DB::Raw("LOWER(titulo)"), "LIKE", "%".$productoString."%"];
        }

        $this->productos = Subproducto::orWhere($matrizA)->orWhereRelation("producto", $matrizB)->orWhereRelation("producto.subcategoria", $matrizB)->get();

        if($this->productos->count() === 0)
        {
            $this->dispatch("alerta", titulo:"Producto {$this->productoNombre} no fue encontrado.", icono:"error");
        }
    }

    public function modificarCantidad(int $id, string $accion)
    {
        if($accion === 'aumentar')
        {
            $this->cartCaja = $this->cartCaja->map(function ($cart) use($id){
                if($cart['subproductoId'] === $id)
                {
                    $c = $cart['cantidad'] + 1;
                    $p = $cart['precio'];
                    $pr = $cart['precio_real'];
                    $d = $cart['descuento'];

                    $subtotal = $c * $pr;
                    $total = $c * $p;

                    $cart['cantidad'] = $c;
                    $cart['subtotal'] = $subtotal;
                    $cart['total'] = $total;
                    $cart['descuento'] = $subtotal - $total;
                }
                return $cart;                
            });
            
        }elseif($accion === 'disminuir')
        {
            $this->cartCaja = $this->cartCaja->map(function ($cart) use($id){
                $c = $cart['cantidad'] - 1;
                if($cart['subproductoId'] === $id)
                {
                    $p = $cart['precio'];
                    $pr = $cart['precio_real'];
                    $d = $cart['descuento'];

                    $subtotal = $c * $pr;
                    $total = $c * $p;

                    $cart['cantidad'] = $c;
                    $cart['subtotal'] = $subtotal;
                    $cart['total'] = $total;
                    $cart['descuento'] = $subtotal - $total;
                }
                return ($c >= 1) ? $cart : NULL;
            });
        }

        $this->reset(['vuelto', 'montoRecibido']);

        $this->subtotal = $this->cartCaja->sum("subtotal");
        $this->total = $this->cartCaja->sum("total");
        $this->totalDescuento = $this->cartCaja->sum("descuento");
        $this->totalProductos = $this->cartCaja->sum("cantidad");   

    }

    public function crearPedidoCompra(object $carts)
    {

        $totalProductos = $carts->sum("cantidad");
        $subtotal = $carts->sum("subtotal");
        $totalPagar = $carts->sum("total");

        $createdAt = $this->fechaVenta . date(" H:i:s");

        // Las ventas pagadas ('C') quedan asociadas a la caja abierta del usuario; los pedidos pendientes ('P') no.
        $cajaId = ($this->tipoRegistro === 'C') ? app(CajaService::class)->cajaParaVenta((int) $this->userId)->id : null;

        //Crear pedido encabezado
        $pedido = PedidoEncabezado::create([
            "caja_id" => $cajaId,
            "tipo_entrega" => $this->tipoEntrega,
            "medio_pago" => $this->medioPago,
            "cantidad" => $totalProductos,
            "subtotal" => $subtotal,
            "descuento" => $this->totalDescuento,
            "total" => round($totalPagar, 0),
            "codigo_descuento" => NULL,
            "user_id" => $this->userId,
            "cliente_id" => $this->clienteId,
            "estado_id" => $this->pedidoEstadoId,
            "created_at" => $createdAt,
            "updated_at" => NOW(),
        ]);

        $pedidoId = $pedido->id;

        //Crear pedido productos
        foreach($carts as $idProducto => $product)
        {

            $subproductoId = $product["subproductoId"];
            $imagen = $product["imagen"];
            $subtitulo = $product["subtitulo"];
            $precio = $product["precio"];
            $subtotal = $product["subtotal"];
            $total = $product["total"];
            $cantidad = $product["cantidad"];
            $stock = $product["stock"];
            $descuento = $product["descuento"];
                // "precio_real" => $subproducto->precio,
                // "factorDescuento" => NULL,
                // "valorDescuento" => NULL,

            PedidoProducto::create([
                "cantidad" => $cantidad,
                "subtotal" => $subtotal,
                "descuento" => $descuento,
                "total" => $total,
                "codigo_descuento" => NULL,
                "subproducto_id" => $idProducto,
                "pedido_id" => $pedidoId,
                "user_id" => $this->userId,
                "estado_id" => $this->pedidoEstadoId,
                "created_at" => $createdAt,
                "updated_at" => NOW(),
            ]);
        }

        // PedidoEncabezado::where("id", "=", $pedidoId)->update(["subtotal" => $totalPagar, "total" => $totalPagar, "updated_at" => NOW()]);

        //Crear el pago que queda a la espera de actualizar dependiendo el medio de pago elegido 
        Pago::create([
            "caja_id" => $cajaId,
            "medio_pago" => $this->medioPago,
            "monto" => $totalPagar,
            "tarjeta" => NULL,
            "fecha_autorizacion" => NULL,
            "fecha_transaccion" => $createdAt,
            "codigo_autorizacion" => $this->codigoAutorizacion,
            "tipo_pago" => NULL,
            "codigo_respuesta" => NULL,
            "monto_cuota" => NULL,
            "cantidad_cuota" => NULL,
            "balance" => NULL,
            "token" => NULL,
            "pedido_id" => $pedidoId,
            "user_id" => $this->userId,
            "estado_id" => $this->pedidoEstadoId,
            "created_at" => $createdAt,
            "updated_at" => NOW(),
        ]);

        // Se asigna la caja con un UPDATE directo (no depende del $fillable de los modelos): así la venta
        // y su pago quedan siempre ligados a la caja aunque Pago / PedidoEncabezado no tengan 'caja_id'.
        if ($cajaId) {
            DB::table('pedido_encabezados')->where('id', $pedidoId)->update(['caja_id' => $cajaId]);
            DB::table('pagos')->where('pedido_id', $pedidoId)->update(['caja_id' => $cajaId]);
        }

        Log::info('CAJA venta', ['pedido' => $pedidoId, 'cajaId' => $cajaId, 'tipo' => $this->tipoRegistro, 'user' => $this->userId]);

    }

    public function cambiarModoBusqueda(string $modo)
    {
        $this->metodoBusqueda = $modo;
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
                        // $c = $cart['cantidad'] + 1;
                        // $p = $cart['precio'];
                        // $cart['cantidad'] = $c;
                        // $cart['subtotal'] =  $c * $p;
                        // $cart['total'] = $c * $p;   
                        
                        $c = $cart['cantidad'] + 1;
                        $p = $cart['precio'];
                        $pr = $cart['precio_real'];
                        $d = $cart['descuento'];

                        $subtotal = $c * $pr;
                        $total = $c * $p;

                        $cart['cantidad'] = $c;
                        $cart['subtotal'] = $subtotal;
                        $cart['total'] = $total;
                        $cart['descuento'] = $subtotal - $total;
                    
                    
                    }

                    return $cart;

                });
                
            }else{

                $this->cartCaja[$subproducto->id] = collect([
                    "subproductoId" => $subproducto->id,
                    "imagen" => $subproducto->imagen,
                    "subtitulo" => ucwords($subproducto->producto->titulo . ' ' . $subproducto->subtitulo),
                    "precio" => $subproducto->precio,
                    "precio_real" => $subproducto->precio,
                    "descuento" => 0,
                    "factor" => NULL,
                    "tasa" => NULL,
                    "cantidad" => 1,
                    "subtotal" => $subproducto->precio * 1,
                    "total" => $subproducto->precio * 1,
                    "stock" => $subproducto->cantidad,
                    "tipo_venta" => $subproducto->tipo_venta,
                ]);

            }

        }else
        {

            $this->dispatch("alerta", titulo:"Código de barra {$this->codigoBarra} no está asociado a un producto.", icono:"error");

        }

        $this->reset(['vuelto', 'montoRecibido', 'productos', 'productoNombre']);
        $this->subtotal = $this->cartCaja->sum("subtotal");
        $this->total = $this->cartCaja->sum("total");
        $this->totalDescuento = $this->cartCaja->sum("descuento");
        $this->totalProductos = $this->cartCaja->sum("cantidad"); 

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

    public function resumenVentasFecha()
    {
        $this->resumenVentas = PedidoEncabezado::select(
                                            DB::raw("estado_id"),
                                            DB::raw("medio_pago"),
                                            DB::raw("COUNT(id) as cantidad_pedidos"),
                                            DB::raw("SUM(cantidad) as total_productos"),
                                            DB::raw("SUM(subtotal) as subtotal_ventas"),
                                            DB::raw("SUM(descuento) as total_descuentos"),
                                            DB::raw("SUM(total) as total_ventas")
                                        )
                                        ->whereDate("created_at", "=", $this->fechaVenta)
                                        ->groupBy("estado_id", "medio_pago")
                                        ->get();

        $this->resumenRecaudaciones = Pago::select(
                                            DB::raw("estado_id"),
                                            DB::raw("medio_pago"),
                                            DB::raw("COUNT(id) as cantidad_pagos"),
                                            DB::raw("SUM(monto) as total_pagos")
                                        )
                                        ->whereDate("fecha_transaccion", "=", $this->fechaVenta)
                                        ->groupBy("estado_id", "medio_pago")
                                        ->get();


        $this->dispatch("modal", id:"modalResumenVentasFecha", estado:"show");
    }

    public function detalleVentasFecha()
    {
        $this->resumenDetallesVentas = PedidoEncabezado::whereDate("created_at", "=", $this->fechaVenta)->orderBy("id", "ASC")->get();
        $this->dispatch("modal", id:"modalDetalleVentasFecha", estado:"show");
    }    

    public function render()
    {
        return view('livewire.admin.pedido.caja-pedidos');
    }
}
