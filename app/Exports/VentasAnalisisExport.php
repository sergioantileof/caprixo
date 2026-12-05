<?php

namespace App\Exports;

use App\Services\Analisis\VentasDatos;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Excel con el detalle de ventas filtrado + resumen por producto y por día de la semana. */
class VentasAnalisisExport implements Export, WithMultipleSheets
{
    private array $datos;

    public function __construct(array $filtros)
    {
        $this->datos = VentasDatos::construir($filtros);
    }

    public function sheets(): array
    {
        $r = $this->datos['resumen'];
        $dias = array_values(VentasDatos::DIAS);

        $productos = array_map(function ($p) use ($dias) {
            $fila = [
                $p['nombre'], $p['categoria'], $p['origen'], $p['proveedor'], $p['unidades'], $p['ingresos'], $p['pedidos'],
                $p['participacion_pct'], $p['clase_abc'], $p['dia_mas_vendido'] ? ucfirst($p['dia_mas_vendido']) : '',
            ];
            foreach ($dias as $d) {
                $fila[] = $p['por_dia_semana'][$d]['promedio_por_dia'];
            }
            $s = $p['stock'];

            return array_merge($fila, [
                $s['actual'] ?? null, $s['minimo'] ?? null, $s['unidad'] ?? null, $s['cobertura_dias'] ?? null,
                $p['calculo_preliminar']['reposicion_sugerida'] ?? null,
            ]);
        }, $r['productos']);

        $porDia = array_map(fn ($d) => [ucfirst($d['dia']), $d['veces_en_periodo'], $d['unidades'], $d['ingresos'], $d['pedidos'], $d['promedio_unidades_por_dia']], $r['ventas_por_dia_semana']);

        $filtros = [['Período', $r['periodo']['desde'] . ' a ' . $r['periodo']['hasta']]];
        foreach ($r['filtros'] as $k => $v) {
            if ($k !== 'periodo') {
                $filtros[] = [ucfirst($k), is_array($v) ? implode(', ', $v) : $v];
            }
        }
        $filtros[] = ['Pedidos', $r['totales']['pedidos']];
        $filtros[] = ['Unidades', $r['totales']['unidades']];
        $filtros[] = ['Ingresos (CLP, con IVA)', $r['totales']['ingresos']];

        return [
            new HojaVentas('Detalle', ['Fecha', 'Día', 'Pedido', 'Producto', 'Categoría', 'Origen', 'Proveedor', 'Cantidad', 'Subtotal', 'Descuento', 'Total', 'Tipo de entrega', 'Medio de pago'],
                array_map(fn ($d) => array_values($d), $this->datos['detalle'])),
            new HojaVentas('Por producto', array_merge(
                ['Producto', 'Categoría', 'Origen', 'Proveedor', 'Unidades', 'Ingresos', 'Pedidos', '% unidades', 'Clase ABC', 'Día más fuerte'],
                array_map(fn ($d) => 'Prom. ' . $d, $dias),
                ['Stock actual', 'Stock mínimo', 'Unidad', 'Cobertura (días)', 'Reposición sugerida']
            ), $productos),
            new HojaVentas('Por día de semana', ['Día', 'Veces en el período', 'Unidades', 'Ingresos', 'Pedidos', 'Promedio unidades por día'], $porDia),
            new HojaVentas('Filtros', ['Filtro', 'Valor'], $filtros),
        ];
    }

    public function resumen(): array
    {
        return $this->datos['resumen'];
    }
}

class HojaVentas implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    public function __construct(private string $titulo, private array $encabezados, private array $filas)
    {
    }

    public function array(): array
    {
        return $this->filas;
    }

    public function headings(): array
    {
        return $this->encabezados;
    }

    public function title(): string
    {
        return $this->titulo;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
