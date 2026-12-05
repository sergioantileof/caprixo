<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Excel con 2 hojas: Inventario (stock actual) y Movimientos (rango de fechas). */
class StockExport implements Export, WithMultipleSheets
{
    public function __construct(
        private Carbon $desde,
        private Carbon $hasta,
        private ?string $tipo = null,
        private ?string $origen = null,
        private ?string $busqueda = null,
    ) {
    }

    public function sheets(): array
    {
        return [
            new StockInventarioSheet(),
            new StockMovimientosSheet($this->desde, $this->hasta, $this->tipo, $this->origen, $this->busqueda),
        ];
    }
}
