<?php

namespace App\Services;

/**
 * Cuadratura de caja por medio de pago (lógica pura, sin base de datos).
 *
 *  Efectivo esperado = monto inicial + ventas en efectivo + ingresos de efectivo − retiros − gastos
 *  Otros medios      = ventas con ese medio (lo que debe coincidir con el cierre del POS, el voucher o el banco)
 *  Diferencia        = declarado − esperado   (negativo = faltante, positivo = sobrante)
 */
final class CajaCuadratura
{
    public const MEDIOS = [
        'efectivo'      => 'Efectivo',
        'debito'        => 'Débito',
        'credito'       => 'Crédito',
        'transferencia' => 'Transferencia',
    ];

    /**
     * @param array<string,int|float> $ventas    ventas cobradas por medio de pago
     * @param array<string,int|float> $mov       totales de movimientos: retiro, gasto, ingreso
     * @param array<string,mixed>|null $declarado montos contados por medio ('' o null = sin declarar)
     * @param array<string,string>|null $etiquetas
     */
    public static function calcular(int $montoInicial, array $ventas, array $mov = [], ?array $declarado = null, ?array $etiquetas = null): array
    {
        $etiquetas ??= self::MEDIOS;
        $claves = array_values(array_unique(array_merge(array_keys($etiquetas), array_keys($ventas))));

        $retiros = (int) round($mov['retiro'] ?? 0);
        $gastos = (int) round($mov['gasto'] ?? 0);
        $ingresos = (int) round($mov['ingreso'] ?? 0);

        $medios = [];
        $t = ['ventas' => 0, 'esperado' => 0, 'declarado' => 0, 'diferencia' => 0, 'faltante' => 0, 'sobrante' => 0];
        $completo = $declarado !== null;

        foreach ($claves as $m) {
            $v = (int) round($ventas[$m] ?? 0);
            $esEfectivo = $m === 'efectivo';

            $esperado = $v + ($esEfectivo ? $montoInicial + $ingresos - $retiros - $gastos : 0);

            $dec = null;
            $dif = null;
            $res = null;
            if ($declarado !== null) {
                $raw = $declarado[$m] ?? null;
                if ($raw === null || $raw === '' || !is_numeric($raw)) {
                    $completo = false;
                } else {
                    $dec = (int) round((float) $raw);
                    $dif = $dec - $esperado;
                    $res = $dif === 0 ? 'cuadra' : ($dif < 0 ? 'faltante' : 'sobrante');
                    $t['declarado'] += $dec;
                    $t['diferencia'] += $dif;
                    $t['faltante'] += $dif < 0 ? -$dif : 0;
                    $t['sobrante'] += $dif > 0 ? $dif : 0;
                }
            }

            $t['ventas'] += $v;
            $t['esperado'] += $esperado;

            $medios[$m] = [
                'etiqueta'   => $etiquetas[$m] ?? ucfirst($m),
                'ventas'     => $v,
                'inicial'    => $esEfectivo ? $montoInicial : 0,
                'ingresos'   => $esEfectivo ? $ingresos : 0,
                'retiros'    => $esEfectivo ? $retiros : 0,
                'gastos'     => $esEfectivo ? $gastos : 0,
                'esperado'   => $esperado,
                'declarado'  => $dec,
                'diferencia' => $dif,
                'resultado'  => $res,
            ];
        }

        $t += ['retiros' => $retiros, 'gastos' => $gastos, 'ingresos' => $ingresos, 'inicial' => $montoInicial];

        return ['medios' => $medios, 'totales' => $t, 'completo' => $completo && $declarado !== null];
    }

    /** Efectivo que debería haber ahora en la gaveta. */
    public static function efectivoDisponible(int $montoInicial, array $ventas, array $mov = []): int
    {
        return self::calcular($montoInicial, $ventas, $mov)['medios']['efectivo']['esperado'];
    }
}
