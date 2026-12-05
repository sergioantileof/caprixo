<?php

namespace App\Exports;

use App\Services\StockCalculator;
use App\Services\StockService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StockInventarioSheet implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles, WithColumnFormatting
{
    public function array(): array
    {
        $filas = array_map(fn ($r) => [
            StockCalculator::CATEGORIAS_ITEM[$r['categoria']] ?? $r['categoria'],
            StockCalculator::TIPOS_ITEM[$r['tipo']] ?? $r['tipo'],
            $r['nombre'],
            $r['detalle'],
            $r['unidad'],
            $r['stock'],
            $r['minimo'],
            StockCalculator::ESTADOS[$r['estado']] ?? $r['estado'],
            round($r['costo'], 2),
            $r['valor'],
            $r['entradas'],
            $r['salidas'],
            $r['fecha_conteo'],
        ], array_values(StockService::resumen()));

        $filas[] = ['', '', 'TOTAL VALOR INVENTARIO', '', '', '', '', '', '', array_sum(array_column($filas, 9)), '', '', ''];

        return $filas;
    }

    public function headings(): array
    {
        return ['Categoría', 'Tipo de control', 'Ítem', 'Detalle', 'Unidad', 'Stock', 'Stock mínimo', 'Estado', 'Costo unitario neto', 'Valor stock (neto)', 'Entradas desde conteo', 'Salidas desde conteo', 'Fecha conteo inicial'];
    }

    public function columnFormats(): array
    {
        return [
            'F' => '#,##0.000', 'G' => '#,##0.000',
            'I' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1, 'J' => NumberFormat::FORMAT_NUMBER,
            'K' => '#,##0.000', 'L' => '#,##0.000',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]], $sheet->getHighestRow() => ['font' => ['bold' => true]]];
    }

    public function title(): string
    {
        return 'Inventario';
    }
}
