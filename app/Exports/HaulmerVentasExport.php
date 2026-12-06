<?php

namespace App\Exports;

use App\Models\HaulmerTransaccion;
use App\Services\Haulmer\HaulmerReporte;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Excel de las ventas del POS con los filtros de la pantalla. */
class HaulmerVentasExport implements Export, WithMultipleSheets
{
    public function __construct(private array $filtros)
    {
    }

    public function sheets(): array
    {
        $f = HaulmerReporte::filtros($this->filtros);
        $ind = HaulmerReporte::indicadores($f);

        $filas = HaulmerReporte::todas($f)->map(fn ($t) => [
            $t->fecha_pago->format('Y-m-d H:i:s'), $t->maquina, $t->serie, $t->secuencia, $t->sale_id,
            HaulmerTransaccion::MEDIOS[$t->medio] ?? $t->medio, $t->tipo, $t->estado,
            $t->monto, $t->comision, $t->monto_sin_comision, $t->abono_fecha?->format('Y-m-d'),
            HaulmerTransaccion::CONCILIACION[$t->conciliacion] ?? $t->conciliacion,
            $t->pedido_id, $t->caja_id, $t->documento_tipo, $t->documento_folio, $t->observacion, $t->medio_caja_original,
        ])->all();

        $resumen = [['Período', $f['desde'] . ' a ' . $f['hasta']], ['Transacciones', $ind['total']['n']], ['Ventas', $ind['total']['monto']],
            ['Comisiones', $ind['total']['comision']], ['Neto a recibir', $ind['total']['neto']], ['Ticket promedio', round($ind['ticket'])], [], ['Medio de pago', 'Transacciones', 'Monto', 'Comisión']];
        foreach ($ind['por_medio'] as $m => $v) {
            $resumen[] = [HaulmerTransaccion::MEDIOS[$m] ?? $m, $v['n'], $v['monto'], $v['comision']];
        }
        $resumen[] = [];
        $resumen[] = ['Conciliación', 'Transacciones', 'Monto'];
        $resumen[] = ['Conciliadas', $ind['conciliadas']['n'], $ind['conciliadas']['monto']];
        $resumen[] = ['Pendientes', $ind['pendientes']['n'], $ind['pendientes']['monto']];
        $resumen[] = ['Ventas en caja (tarjeta) sin transacción POS', $ind['caja']['sin_pos_n'], $ind['caja']['sin_pos_monto']];

        return [
            new HojaHaulmer('Transacciones', ['Fecha y hora', 'Máquina', 'N° serie', 'Secuencia', 'Sale ID', 'Medio de pago', 'Tipo POS', 'Estado POS', 'Monto', 'Comisión', 'Monto sin comisión',
                'Fecha de abono', 'Conciliación', 'Venta (pedido)', 'Caja', 'Tipo documento', 'Folio documento', 'Observación', 'Medio original en caja'], $filas),
            new HojaHaulmer('Resumen', ['Indicador', 'Valor'], $resumen),
        ];
    }
}

class HojaHaulmer implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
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
