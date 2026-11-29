<?php

namespace App\Exports;

use App\Exports\PedidosExport;
use App\Exports\ProductosExport;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PedidosProductosExport implements WithMultipleSheets
{

    use Exportable;

    public Carbon $fechaHoy;

    public function __construct(Carbon $fechaHoy)
    {
        $this->fechaHoy = $fechaHoy;
    }

    public function sheets(): array
    {
        return [
            0 => new PedidosExport($this->fechaHoy),
            1 => new ProductosExport($this->fechaHoy),
        ];
    }
}
