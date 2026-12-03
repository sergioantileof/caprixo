<?php

namespace App\Livewire\Admin\Compra;

use App\Models\ComprasEncabezado;
use App\Models\ComprasProducto;
use App\Models\Subcategoria;
use App\Models\Subproducto;
use App\Models\User;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Livewire\Component;
use Illuminate\Support\Facades\DB;

class ListCompras extends Component
{

    use WithPagination;

    #[Url(as: 'e', except: 8)]
    public int $estadoId = 8;

    #[Url(as: 'm', except: NULL)]
    public ?string $medioPago;

    #[Url(as: 'pn', except: NULL)]
    public ?string $proveedorNombre;
    
    #[Url(as: 'fci', except: NULL)]
    public ?string $fechaCompraInicio;
    
    #[Url(as: 'fcf', except: NULL)]
    public ?string $fechaCompraFin;
    
    public int $porPagina = 20;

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
        $this->pedidoEncabezado = ComprasEncabezado::find($idPedido);
        $this->pedidoProductos = ComprasProducto::with(['subproducto.producto', 'materiaPrima'])->where('compra_id', $idPedido)->orderBy("id", "asc")->get();

        $this->pedidoEstadoId = $this->pedidoEncabezado->estado_id;
        $this->pedidoMedioPago = $this->pedidoEncabezado->medio_pago;
        $this->subtotalPedido = (int) $this->pedidoProductos->sum('neto');
        $this->totalPedido = $this->pedidoProductos->sum('total');


        $this->dispatch("modal", id:"modalPedidoProductos", estado:"show");
    }

    public function actualizarPedidoEstado()
    {
        ComprasEncabezado::where("id", "=", $this->pedidoId)->update(["estado_id" => $this->pedidoEstadoId, "medio_pago" => $this->pedidoMedioPago, "updated_at" => NOW()]);

        $this->reset(['pedidoId', 'pedidoEncabezado', 'pedidoProductos', 'pedidoEstadoId', 'subtotalPedido', 'totalPedido', 'pedidoMedioPago']);
        $this->dispatch("actualizaComponente");
        $this->dispatch("modal", id:"modalPedidoProductos", estado:"hide");
        $this->dispatch("mensaje", texto:"Estado del pedido actualizado exitosamente.", icono:"success");
    }

    public function render()
    {
        $compras = ComprasEncabezado::when(!empty($this->estadoId), function($query){
            $query->where("estado_id", "=", $this->estadoId);
        })
        ->when(!empty($this->medioPago), function($query){
            $query->where("medio_pago", "=", $this->medioPago);
        })
        ->when(!empty($this->proveedorNombre), function($query){
            $query->whereRelation("proveedor", DB::Raw("LOWER(titulo)"), "LIKE", "%".strtolower($this->proveedorNombre)."%");
        })
        ->when(!empty($this->fechaCompraInicio) && empty($this->fechaCompraFin), function($query){
            $query->whereBetween("created_at", [$this->fechaCompraInicio . ' 00:00:00', $this->fechaCompraInicio . ' 23:59:59']);
        })
        ->when(!empty($this->fechaCompraInicio) && !empty($this->fechaCompraFin), function($query){
            $query->whereBetween("created_at", [$this->fechaCompraInicio . ' 00:00:00', $this->fechaCompraFin . ' 23:59:59']);
        })
        ->orderBy("id", "desc")
        ->paginate($this->porPagina)
        ->withQueryString();

        return view('livewire.admin.compra.list-compras', compact('compras'));
    }
}
