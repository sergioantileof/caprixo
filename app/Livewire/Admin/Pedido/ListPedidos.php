<?php

namespace App\Livewire\Admin\Pedido;

use App\Models\Pago;
use App\Models\PedidoEncabezado;
use App\Models\PedidoProducto;
use App\Models\Subcategoria;
use App\Models\Subproducto;
use App\Models\User;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Livewire\Component;
use Illuminate\Support\Facades\DB;

class ListPedidos extends Component
{

    use WithPagination;

    #[Url(as: 'e', except: 3)]
    public int $estadoId = 3;

    #[Url(as: 'm', except: NULL)]
    public ?string $medioPago;

    #[Url(as: 'cn', except: NULL)]
    public ?string $clienteNombre;
    
    #[Url(as: 'fci', except: NULL)]
    public ?string $fechaCompraInicio;
    
    #[Url(as: 'fcf', except: NULL)]
    public ?string $fechaCompraFin;
    
    public int $porPagina = 20;

    public ?string $codigoAutorizacion = NULL;
    public object $users;
    public object $subproductos;
    public object $subcategorias;

    public ?object $pedidoProductos;
    public ?object $pedidoEncabezado;
    public ?int $subtotalPedido;
    public ?int $totalPedido;
    public ?int $pedidoEstadoId;
    public ?int $pedidoId;
    public ?string $pedidoMedioPago;
    public string $fechaVenta;
    public string $fechaPago;
    public ?string $pedidoCodigoAutorizacion;

    public ?int $userId;
    public ?string $tipoEntrega;
    public ?array $subproductoIds;
    public ?array $cantidades;

    protected $listeners = [
        'actualizaComponente' => 'mount'
    ];

    public function mount()
    {
        $this->fechaVenta = date("Y-m-d");
        $this->fechaPago = date("Y-m-d");
    }

    public function boot()
    {

        $this->users = User::orderBy("id", "desc")->get();
        $this->subproductos = Subproducto::where("activo", true)->orderBy("id", "desc")->get();
        $this->subcategorias = Subcategoria::where("activo", true)->orderBy("id", "desc")->get();
        $this->subproductoIds = [];
        $this->cantidades = [];

    }
    
    public function verPedidoDetalle(int $idPedido)
    {
        $this->pedidoId = $idPedido;
        $this->pedidoEncabezado = PedidoEncabezado::find($idPedido);
        $this->pedidoProductos = PedidoProducto::where('pedido_id', $idPedido)->orderBy("id", "asc")->get();

        $pago = Pago::where('pedido_id', $idPedido)->orderBy("id", "asc")->first();

        $this->pedidoEstadoId = $this->pedidoEncabezado->estado_id;
        $this->pedidoMedioPago = $this->pedidoEncabezado->medio_pago;
        $this->pedidoCodigoAutorizacion = $pago->codigo_autorizacion;

        $this->subtotalPedido = $this->pedidoProductos->sum('subtotal');
        $this->totalPedido = $this->pedidoProductos->sum('total');


        $this->dispatch("modal", id:"modalPedidoProductos", estado:"show");
    }

    public function agregarPedido()
    {
        $this->dispatch("modal", id:"modalAgregarPedido", estado:"show");
    }

    public function crearPedido()
    {
        $this->validate([
            'userId' => ['required'],
            'tipoEntrega' => ['required', 'string'],
            'medioPago' => ['required', 'string'],
        ]);

        $cantidades = [];
        foreach($this->subproductoIds as $i => $idProducto)
        {
            $cantidades[$idProducto] = $this->cantidades[$i];
        }

        $subproductos = Subproducto::whereIn("id", $this->subproductoIds)->where("activo", true)->orderBy("id", "asc")->get();

        $estadoId = 4;//Recibido
        $totalProductos = collect($this->cantidades)->sum();
        $totalPagar = 1;

        // dd($this->userId, $this->tipoEntrega, $this->medioPago, $this->subproductoIds, $this->cantidades, $subproductos, $totalProductos, $cantidades);

        $createdAt = $this->fechaVenta . date(" H:i:s");

        //Crear pedido encabezado
        $pedido = PedidoEncabezado::create([
            "tipo_entrega" => $this->tipoEntrega,
            "medio_pago" => $this->medioPago,
            "cantidad" => $totalProductos,
            "subtotal" => $totalPagar,
            "descuento" => 0,
            "total" => $totalPagar,
            "codigo_descuento" => NULL,
            "user_id" => $this->userId,
            "estado_id" => $estadoId,
            "created_at" => $createdAt,
            "updated_at" => NOW(),
        ]);
        $pedidoId = $pedido->id;

        $totalPagar = 0;

        //Crear pedido productos
        foreach($subproductos as $p => $product)
        {

            $idProducto = $product->id;
            $cantidad = $cantidades[$idProducto];
            $total = $product->precio * $cantidad;
            $totalPagar += $total;

            PedidoProducto::create([
                "cantidad" => $cantidad,
                "subtotal" => $total,
                "descuento" => 0,
                "total" => $total,
                "codigo_descuento" => NULL,
                "subproducto_id" => $idProducto,
                "pedido_id" => $pedidoId,
                "user_id" => $this->userId,
                "estado_id" => $estadoId,
                "created_at" => $createdAt,
                "updated_at" => NOW(),
            ]);
        }

        PedidoEncabezado::where("id", "=", $pedidoId)->update(["subtotal" => $totalPagar, "total" => $totalPagar, "updated_at" => NOW()]);

        //Crear el pago que queda a la espera de actualizar dependiendo el medio de pago elegido 
        Pago::create([
            "medio_pago" => $this->medioPago,
            "monto" => $totalPagar,
            "tarjeta" => NULL,
            "fecha_autorizacion" => NULL,
            "fecha_transaccion" => $createdAt,
            "codigo_autorizacion" => NULL,
            "tipo_pago" => NULL,
            "codigo_respuesta" => NULL,
            "monto_cuota" => NULL,
            "cantidad_cuota" => NULL,
            "balance" => NULL,
            "token" => NULL,
            "pedido_id" => $pedidoId,
            "user_id" => $this->userId,
            "estado_id" => $estadoId,
            "created_at" => $createdAt,
            "updated_at" => NOW(),
        ]);

        $this->dispatch("actualizaComponente");
        $this->dispatch("modal", id:"modalAgregarPedido", estado:"hide");
        $this->dispatch("mensaje", texto:"Pedido creado exitosamente.", icono:"success");
    }

    public function actualizarPedidoEstado()
    {
        PedidoEncabezado::where("id", "=", $this->pedidoId)->update(["estado_id" => $this->pedidoEstadoId, "medio_pago" => $this->pedidoMedioPago, "updated_at" => NOW()]);

        $fechaPago = $this->fechaPago . date(" H:i:s");

        if($this->pedidoEstadoId === 8)
        {
            Pago::where("pedido_id", "=", $this->pedidoId)->update(
                [
                    "estado_id" => $this->pedidoEstadoId, 
                    "codigo_autorizacion" => $this->codigoAutorizacion, 
                    "medio_pago" => $this->pedidoMedioPago, 
                    "fecha_transaccion" => $fechaPago,
                    "updated_at" => NOW()
                ]);
        }

        $this->reset(['pedidoId', 'pedidoEncabezado', 'pedidoProductos', 'pedidoEstadoId', 'subtotalPedido', 'totalPedido', 'pedidoMedioPago', 'codigoAutorizacion']);
        $this->dispatch("actualizaComponente");
        $this->dispatch("modal", id:"modalPedidoProductos", estado:"hide");
        $this->dispatch("mensaje", texto:"Estado del pedido actualizado exitosamente.", icono:"success");
    }

    public function render()
    {
        $pedidos = PedidoEncabezado::when(!empty($this->estadoId), function($query){
            $query->where("estado_id", "=", $this->estadoId);
        })
        ->when(!empty($this->medioPago), function($query){
            $query->where("medio_pago", "=", $this->medioPago);
        })
        ->when(!empty($this->clienteNombre), function($query){
            $query->whereRelation("cliente", DB::Raw("LOWER(name)"), "LIKE", "%".strtolower($this->clienteNombre)."%")
                  ->orWhereRelation("cliente", DB::Raw("LOWER(lastname)"), "LIKE", "%".strtolower($this->clienteNombre)."%");
        })
        ->when(!empty($this->fechaCompraInicio) && empty($this->fechaCompraFin), function($query){
            $query->whereBetween("created_at", [$this->fechaCompraInicio . ' 00:00:00', $this->fechaCompraInicio . ' 23:59:59']);
        })
        ->when(!empty($this->fechaCompraInicio) && !empty($this->fechaCompraFin), function($query){
            $query->whereBetween("created_at", [$this->fechaCompraInicio . ' 00:00:00', $this->fechaCompraFin . ' 23:59:59']);
        })
        ->orderBy("id", "desc")
        ->paginate($this->porPagina)->withQueryString();

        return view('livewire.admin.pedido.list-pedidos', compact('pedidos'));
    }
}
