<?php

namespace App\Exports;

use App\Services\StockCalculator;
use App\Services\StockService;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StockMovimientosSheet implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles, WithColumnFormatting
{
    public function __construct(
        private Carbon $desde,
        private Carbon $hasta,
        private ?string $tipo = null,
        private ?string $origen = null,
        private ?string $busqueda = null,
    ) {
    }

    public function array(): array
    {
        $movs = StockCalculator::movimientos(
            StockService::datos(),
            $this->desde->copy()->startOfDay()->toDateTimeString(),
            $this->hasta->copy()->endOfDay()->toDateTimeString(),
            $this->tipo ?: null, $this->origen ?: null, $this->busqueda ?: null
        );

        return array_map(fn ($m) => [
            $m['fecha'],
            $m['nombre'],
            ucfirst($m['tipo']),
            ['compra' => 'Compra', 'venta' => 'Venta', 'receta' => 'Receta', 'manual' => 'Manual'][$m['origen']] ?? $m['origen'],
            StockCalculator::MOTIVOS[$m['motivo']] ?? $m['motivo'],
            $m['cantidad'] > 0 ? $m['cantidad'] : null,
            $m['cantidad'] < 0 ? -$m['cantidad'] : null,
            $m['unidad'],
            $m['documento'],
            $m['detalle'],
        ], $movs);
    }

    public function headings(): array
    {
        return ['Fecha', 'Ítem', 'Tipo', 'Origen', 'Motivo', 'Entrada', 'Salida', 'Unidad', 'Documento', 'Detalle'];
    }

    public function columnFormats(): array
    {
        return ['F' => '#,##0.000', 'G' => '#,##0.000'];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function title(): string
    {
        return 'Movimientos';
    }
}
