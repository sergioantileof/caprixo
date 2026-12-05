<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Plantilla de ejemplo para importar materias primas (Excel o CSV). */
class MateriaPrimaPlantillaExport implements Export, FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles, WithColumnFormatting, WithCustomCsvSettings
{
    /** @param string[] $ruts RUT de proveedores reales para que el ejemplo se pueda importar tal cual */
    public function __construct(private array $ruts = [])
    {
    }

    public function array(): array
    {
        $rut = fn (int $i) => $this->ruts[$i % max(count($this->ruts), 1)] ?? '76.123.456-K';

        return [
            ['Amasandería',   'Materia prima', 'Harina de trigo 25 kg', 'Bolsa',   1,  19900, $rut(0), 'Activo'],
            ['Amasandería',   'Materia prima', 'Levadura fresca',       'Paquete', 10, 8500,  $rut(1), 'Activo'],
            ['Centro Market', 'Producto (se revende)', 'Bebida 1,5 L',     'Unidad',  6,  7200,  $rut(2), ''],
            ['Amasandería',   'Insumo (para la venta)', 'Caja de pizza 33 cm', 'Paquete', 50, 21000, $rut(1), 'Activo'],
        ];
    }

    public function headings(): array
    {
        return ['empresa', 'categoria', 'titulo', 'formato', 'cantidad', 'precio', 'proveedor_rut', 'estado'];
    }

    public function columnFormats(): array
    {
        return [
            'E' => NumberFormat::FORMAT_NUMBER,
            'F' => NumberFormat::FORMAT_NUMBER,
            'G' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function title(): string
    {
        return 'Materias primas';
    }

    /** CSV con punto y coma y BOM: se abre bien en Excel en español. */
    public function getCsvSettings(): array
    {
        return ['delimiter' => ';', 'use_bom' => true];
    }
}
