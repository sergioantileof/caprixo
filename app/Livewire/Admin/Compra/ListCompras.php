<?php

namespace App\Livewire\Admin\Compra;

use App\Models\ComprasEncabezado;
use App\Models\ComprasProducto;
use App\Models\Subcategoria;
use App\Models\Subproducto;
use App\Models\User;
use App\Exports\ComprasExport;
use App\Models\FacturaCarga;
use App\Services\ComprasBuscador;
use Livewire\Attributes\Url;
use Maatwebsite\Excel\Facades\Excel;
use Livewire\WithPagination;
use Livewire\Component;
use Illuminate\Support\Facades\DB;

class ListCompras extends Component
{

    use WithPagination;

    #[Url(as: 'e', except: 8)]
    public int|string|null $estadoId = 8;

    #[Url(as: 'm', except: '')]
    public ?string $medioPago = '';

    #[Url(as: 'pn', except: '')]
    public ?string $proveedorNombre = '';

    #[Url(as: 'fci', except: '')]
    public ?string $fechaCompraInicio = '';

    #[Url(as: 'fcf', except: '')]
    public ?string $fechaCompraFin = '';

    // Buscador de facturas y productos
    #[Url(as: 'nd', except: '')]
    public string $numeroDocumento = '';

    #[Url(as: 'pr', except: '')]
    public string $producto = '';

    /** '' | mp | sp */
    #[Url(as: 'ti', except: '')]
    public string $tipoItem = '';

    #[Url(as: 'td', except: '')]
    public string $tipoDoc = '';

    #[Url(as: 'mn', except: '')]
    public string $montoMin = '';

    #[Url(as: 'mx', except: '')]
    public string $montoMax = '';

    /** '' | factura | manual */
    #[Url(as: 'or', except: '')]
    public string $origen = '';
    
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

    /** Filtros activos (los mismos para el listado y para el Excel). */
    public function filtros(): array
    {
        return [
            'estado' => (string) ($this->estadoId ?? ''), 'medio' => (string) $this->medioPago, 'proveedor' => (string) $this->proveedorNombre,
            'desde' => (string) $this->fechaCompraInicio, 'hasta' => (string) $this->fechaCompraFin,
            'numero' => $this->numeroDocumento, 'producto' => $this->producto, 'tipoItem' => $this->tipoItem, 'tipoDoc' => $this->tipoDoc,
            'montoMin' => $this->montoMin, 'montoMax' => $this->montoMax, 'origen' => $this->origen,
        ];
    }

    public function updated($propiedad): void
    {
        $this->resetPage();
    }

    /** Quita todos los filtros (incluido el estado) para buscar en todas las compras. */
    public function limpiarFiltros(): void
    {
        $this->reset(['medioPago', 'proveedorNombre', 'fechaCompraInicio', 'fechaCompraFin', 'numeroDocumento', 'producto', 'tipoItem', 'tipoDoc', 'montoMin', 'montoMax', 'origen']);
        $this->estadoId = '';
        $this->resetPage();
    }

    public function exportar()
    {
        return Excel::download(new ComprasExport($this->filtros()), 'Compras_' . date('Ymd-His') . '.xlsx');
    }

    public function render()
    {
        $f = $this->filtros();
        $consulta = ComprasBuscador::consulta($f);

        $resumen = [
            'compras' => (clone $consulta)->count(),
            'neto' => (int) (clone $consulta)->sum('neto'),
            'total' => (int) (clone $consulta)->sum('total'),
        ];

        $compras = $consulta
            ->with(['proveedor', 'estado', 'user'])
            ->when(ComprasBuscador::buscaProducto($f), fn ($q) => $q->with(['productos' => ComprasBuscador::lineasDe($f)]))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($this->porPagina)
            ->withQueryString();

        // ¿Hay facturas con ese número que todavía no se aprueban (pre-cargadas)?
        $pendientes = collect();
        $n = preg_replace('/\D+/', '', $this->numeroDocumento);
        if ($n !== '') {
            $pendientes = FacturaCarga::whereIn('estado', [FacturaCarga::EN_COLA, FacturaCarga::PROCESANDO, FacturaCarga::POR_REVISAR, FacturaCarga::ERROR])
                ->whereRaw('CAST(numero_documento AS TEXT) LIKE ?', ['%' . $n . '%'])
                ->orderByDesc('id')->limit(5)->get();
        }

        return view('livewire.admin.compra.list-compras', [
            'compras' => $compras,
            'resumen' => $resumen,
            'buscaProducto' => ComprasBuscador::buscaProducto($f),
            'pendientes' => $pendientes,
        ]);
    }
}
