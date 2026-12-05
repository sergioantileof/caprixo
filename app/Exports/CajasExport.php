<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Hoja 1: una fila por caja. Hoja 2: cuadratura por medio de pago (caja × medio). */
class CajasExport implements Export, WithMultipleSheets
{
    /** @param array<int,array<string,mixed>> $filas filas de CajaService::filas() */
    public function __construct(private array $filas)
    {
    }

    public function sheets(): array
    {
        $medios = config('caja.medios');
        $f = fn ($d) => $d?->format('Y-m-d H:i');

        $cajas = [];
        $cuadratura = [];
        foreach ($this->filas as $r) {
            $fila = [
                $r['folio'], $r['responsable'], $f($r['abierta_at']), $f($r['cerrada_at']),
                $r['estado'] === 'abierta' ? 'Abierta' : 'Cerrada', $r['aprobada'] ? 'Sí' : 'No',
                $r['inicial'], $r['n_ventas'], $r['ventas'], $r['descuentos'],
            ];
            foreach ($medios as $k => $_) {
                $fila[] = (int) ($r['medios'][$k]['ventas'] ?? 0);
            }
            array_push($fila, $r['ingresos'], $r['retiros'], $r['gastos'], $r['esperado'], $r['declarado'], $r['faltante'], $r['sobrante'], $r['nota_cierre']);
            $cajas[] = $fila;

            foreach ($r['medios'] as $k => $m) {
                $cuadratura[] = [
                    $r['folio'], $r['responsable'], $f($r['abierta_at']), $m['etiqueta'] ?? ($medios[$k] ?? $k),
                    (int) $m['ventas'], (int) $m['esperado'], $m['declarado'], $m['diferencia'],
                    ['faltante' => 'Faltante', 'sobrante' => 'Sobrante', 'cuadra' => 'Cuadra'][$m['resultado'] ?? ''] ?? '',
                ];
            }
        }

        $cab = ['Caja', 'Responsable', 'Apertura', 'Cierre', 'Estado', 'Aprobada', 'Efectivo inicial', 'N° ventas', 'Total ventas', 'Descuentos'];
        foreach ($medios as $etq) {
            $cab[] = 'Ventas ' . $etq;
        }
        array_push($cab, 'Ingresos efectivo', 'Retiros', 'Gastos', 'Total esperado', 'Total declarado', 'Faltante', 'Sobrante', 'Nota de cierre');

        return [
            new HojaCajas('Cajas', $cab, $cajas),
            new HojaCajas('Cuadratura por medio', ['Caja', 'Responsable', 'Apertura', 'Medio de pago', 'Ventas', 'Esperado', 'Declarado', 'Diferencia', 'Resultado'], $cuadratura),
        ];
    }
}
