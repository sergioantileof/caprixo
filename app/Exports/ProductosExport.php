<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use App\Models\PedidoProducto;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class ProductosExport implements Export, FromCollection, WithHeadings, WithMapping, WithTitle
{
    public Carbon $fechaHoy;

    public function __construct(Carbon $fechaHoy)
    {
        $this->fechaHoy = $fechaHoy;
    }

    public function collection(): Collection
    {
        $fechaHoyInicio = $this->fechaHoy->format("Y-m-d 00:00:00");
        $fechaHoyFin = $this->fechaHoy->format("Y-m-d 23:59:59");
        return PedidoProducto::whereBetween("created_at", [$fechaHoyInicio, $fechaHoyFin])
            ->select(
                'id',
                'subproducto_id',
                'cantidad',
                'subtotal',
                'descuento',
                'total',
                'pedido_id',
                'estado_id',
                'created_at'
            )
            ->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Categoría',
            'Subcategoría',
            'Producto',
            'SubProducto',
            'Cantidad',
            'Subtotal',
            'Descuento',
            'Total',
            'Pedido Id',
            'Estado',
            'Fecha de Creación',
            'Hora de Creación',
        ];
    }

    public function map($data): array
    {
        return [
            $data->id,
            ucwords($data->subproducto->producto->subcategoria->categoria->titulo),
            ucwords($data->subproducto->producto->subcategoria->titulo),
            ucwords($data->subproducto->producto->titulo),            
            ucwords($data->subproducto->producto->subcategoria->categoria->titulo.' '.$data->subproducto->producto->subcategoria->titulo.' '.$data->subproducto->producto->titulo.' '.$data->subproducto->subtitulo),
            $data->cantidad,
            $data->subtotal,
            $data->descuento,
            $data->total,
            $data->pedido_id,
            ucwords($data->estado->titulo),
            $data->created_at->format('d-m-Y'),
            $data->created_at->format('H:i:s'),
        ];
    }

    public function title(): string
    {
        return 'Productos';
    }

}
