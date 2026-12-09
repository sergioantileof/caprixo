<?php

namespace App\Exports;

use App\Models\HaulmerTransaccion;
use App\Services\Haulmer\HaulmerAbonos;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

/** Excel de abonos: resumen por fecha de abono y detalle de las ventas que componen cada depósito. */
class HaulmerAbonosExport implements Export, WithMultipleSheets
{
    public function __construct(private array $filtros)
    {
    }

    public function sheets(): array
    {
        $cuotas = HaulmerAbonos::cuotas($this->filtros);
        $r = HaulmerAbonos::resumen($cuotas);

        $resumen = $r['dias']->map(fn ($d) => [$d['fecha'], $d['n'], round($d['bruto']), round($d['comision'], 2), round($d['neto']), $d['abonado'] ? 'Abonado' : 'Por abonar'])->all();
        $resumen[] = ['TOTAL', $r['total']['n'], round($r['total']['bruto']), round($r['total']['comision'], 2), round($r['total']['neto']), ''];

        $detalle = $cuotas->map(fn ($x) => [
            $x['fecha_abono'], $x['fecha_venta']->format('Y-m-d H:i:s'), $x['maquina'], $x['secuencia'], HaulmerTransaccion::MEDIOS[$x['medio']] ?? $x['medio'],
            $x['cuotas'] > 1 ? $x['cuota'] . ' de ' . $x['cuotas'] : '', round($x['monto_venta']), round($x['bruto']), round($x['comision'], 2), round($x['neto']),
            $x['pedido_id'], $x['caja_id'], $x['documento'],
        ])->all();

        return [
            new HojaAbonos('Por fecha de abono', ['Fecha de abono', 'Ventas', 'Venta bruta', 'Comisión', 'Total abonado (neto)', 'Estado'], $resumen),
            new HojaAbonos('Detalle', ['Fecha de abono', 'Fecha venta', 'Máquina', 'Secuencia', 'Medio', 'Cuota', 'Monto venta', 'Bruto abonado', 'Comisión', 'Neto', 'Venta caja (pedido)', 'Caja', 'Documento'], $detalle),
        ];
    }
}

class HojaAbonos implements FromArray, WithHeadings, WithTitle, ShouldAutoSize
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
}
