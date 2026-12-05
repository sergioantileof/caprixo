<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use App\Models\PedidoEncabezado;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class PedidosExport implements Export, FromCollection, WithHeadings, WithMapping, WithTitle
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
        return PedidoEncabezado::whereBetween("created_at", [$fechaHoyInicio, $fechaHoyFin])
                    ->select(
                        'id',
                        'tipo_entrega',
                        'medio_pago',
                        'cantidad',
                        'subtotal',
                        'descuento',
                        'total',
                        'estado_id',
                        'created_at'
                    )
                    ->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Tipo de Entrega',
            'Medio de Pago',
            'Cantidad',
            'Subtotal',
            'Descuento',
            'Total',
            'Estado',
            'Fecha de Creación',
            'Hora de Creación',
        ];
    }

    public function map($data): array
    {
        return [
            $data->id,
            ucwords($data->tipo_entrega),
            ucwords($data->medio_pago),
            $data->cantidad,
            $data->subtotal,
            $data->descuento,
            $data->total,
            ucwords($data->estado->titulo),
            $data->created_at->format('d-m-Y'),
            $data->created_at->format('H:i:s'),
        ];
    }

    public function title(): string
    {
        return 'Pedidos';
    }

}
