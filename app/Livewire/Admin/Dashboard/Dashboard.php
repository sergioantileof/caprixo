<?php

namespace App\Livewire\Admin\Dashboard;

use App\Exports\PedidosExport;
use App\Exports\ProductosExport;
use App\Models\PedidoEncabezado;
use App\Models\PedidoProducto;
use App\Models\User;
use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class Dashboard extends Component
{

    public object $acumulado;
    public object $ventasHoy;
    public array $acumuladoMedioPago;
    public object $ultimaSemana;
    public object $clientes;
    public object $ultimosTreitaDias;

    public object $pedidos;
    public object $productos;

    public array $ventasPorFecha;

    public Carbon $fechaInicio;
    public Carbon $fechaHoy;

    public function boot()
    {

        $this->fechaHoy = (empty($this->fechaInicio)) ? Carbon::now() : Carbon::parse($this->fechaInicio);
        $fechaHoyInicio = $this->fechaHoy->format("Y-m-d 00:00:00");
        $fechaHoyFin = $this->fechaHoy->format("Y-m-d 23:59:59");
        $fechaSieteDias =Carbon::now()->subDays(7)->format("Y-m-d 00:00:00");
        $fechaTreintaDias =Carbon::now()->subDays(30)->format("Y-m-d 00:00:00");
        $fechaNoventaDias =Carbon::now()->subDays(90)->format("Y-m-d 00:00:00");

        $this->acumulado = PedidoEncabezado::select(DB::Raw("SUM(total) as total"), DB::Raw("COUNT(id) as cantidad"))->first();
        $this->ventasHoy = PedidoEncabezado::select(DB::Raw("SUM(total) as total"), DB::Raw("COUNT(id) as cantidad"))->whereBetween("created_at", [$fechaHoyInicio, $fechaHoyFin])->first();        
        $this->ultimaSemana = PedidoEncabezado::select(DB::Raw("SUM(total) as total"), DB::Raw("COUNT(id) as cantidad"))->where("created_at", ">=", $fechaSieteDias)->first();
        $this->ultimosTreitaDias = PedidoEncabezado::select(DB::Raw("SUM(total) as total"), DB::Raw("AVG(total) as promedio"), DB::Raw("COUNT(id) as cantidad"))->where("created_at", ">=", $fechaTreintaDias)->first();
        $this->clientes = User::select(DB::Raw("COUNT(id) as cantidad"))->where("admin", "=", false)->first();
        $this->pedidos = PedidoEncabezado::orderBy("id", "DESC")->limit(10)->get();
        $this->productos = PedidoProducto::with(["subproducto"])->select(DB::Raw("subproducto_id"), DB::Raw("SUM(cantidad) as cantidad"), DB::Raw("SUM(total) as total"))
                            ->groupBy(DB::Raw("subproducto_id"))
                            ->orderBy(DB::Raw("SUM(cantidad)"), "DESC")
                            ->limit(10)
                            ->get();

        $acumuladoMedioPago = PedidoEncabezado::select("medio_pago", DB::Raw("COUNT(id) as cantidad"))->groupBy("medio_pago")->get();                            
        $ventasPorFecha = PedidoEncabezado::select(DB::Raw("TO_CHAR(created_at, 'YYYY-MM-DD') as fecha"), DB::Raw("SUM(total) as total"), DB::Raw("AVG(total) as promedio"), DB::Raw("COUNT(id) as cantidad"))
                                ->where("created_at", ">=", $fechaNoventaDias)
                                ->groupBy(DB::Raw("TO_CHAR(created_at, 'YYYY-MM-DD')"))
                                ->orderBy(DB::Raw("TO_CHAR(created_at, 'YYYY-MM-DD')"), "ASC")
                                ->get();

        foreach($ventasPorFecha as $venta)
        {
            $this->ventasPorFecha["fecha"][] = $venta->fecha;
            $this->ventasPorFecha["total"][] = $venta->total;
            $this->ventasPorFecha["promedio"][] = $venta->promedio;
            $this->ventasPorFecha["cantidad"][] = $venta->cantidad;   
        }

        foreach($acumuladoMedioPago as $medioPago)
        {
            $this->acumuladoMedioPago[ucwords($medioPago->medio_pago)][] = $medioPago->cantidad;
        }
    }

    public function generarReportePedidos()
    {
        return Excel::download(new PedidosExport($this->fechaHoy), 'Pedidos_' . date("Ymd-His") . '.xlsx');
    }

    public function generarReporteProductos()
    {
        return Excel::download(new ProductosExport($this->fechaHoy), 'Pedidos_Productos_' . date("Ymd-His") . '.xlsx');
    }    

    public function render()
    {
        return view('livewire.admin.dashboard.dashboard');
    }
}
