<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use App\Services\ReporteSubproductosService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Mismos datos y filtros que la pantalla "Subproductos por proveedor". */
class SubproductosProveedorExport implements Export, FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles, WithColumnFormatting
{
    public function __construct(
        private Carbon $desde,
        private Carbon $hasta,
        private string $proveedor = '',
        private string $estado = 'confirmadas',
        private string $busqueda = '',
        private string $orden = 'monto',
        private bool $sinVentas = true,
    ) {
    }

    public function collection(): Collection
    {
        $r = ReporteSubproductosService::generar(
            $this->desde, $this->hasta, $this->proveedor, $this->estado, $this->busqueda, $this->orden, $this->sinVentas
        );

        $filas = $r['filas']->map(fn ($f) => [
            $f['id'],
            $f['proveedor'],
            $f['categoria'],
            $f['subcategoria'],
            $f['nombre'],
            $f['codigo_barra'],
            $f['precio'],
            $f['precio_compra_neto'],
            $f['cantidad'],
            $f['pedidos'],
            $f['monto'],
            $f['costo_total'],
            $f['porcentaje'] / 100,
        ]);

        // Fila de totales al final
        $filas->push([
            '', '', '', '', 'TOTAL', '', '', '',
            $r['totales']['cantidad'],
            '',
            $r['totales']['monto'],
            $r['totales']['costo'],
            '',
        ]);

        return $filas;
    }

    public function headings(): array
    {
        return [
            'ID',
            'Proveedor',
            'Categoría',
            'Subcategoría',
            'Subproducto',
            'Código de barra',
            'Precio actual',
            'Precio compra neto',
            'Cantidad vendida',
            'Pedidos',
            'Monto total vendido',
            'Costo compra neto',
            '% del monto',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'F' => NumberFormat::FORMAT_TEXT,
            'G' => NumberFormat::FORMAT_NUMBER,
            'H' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
            'I' => NumberFormat::FORMAT_NUMBER,
            'J' => NumberFormat::FORMAT_NUMBER,
            'K' => NumberFormat::FORMAT_NUMBER,
            'L' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
            'M' => NumberFormat::FORMAT_PERCENTAGE_00,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $ultima = $sheet->getHighestRow(); // la última fila es el total

        return [
            1        => ['font' => ['bold' => true]],
            $ultima  => ['font' => ['bold' => true]],
        ];
    }

    public function title(): string
    {
        return 'Subproductos por proveedor';
    }
}
