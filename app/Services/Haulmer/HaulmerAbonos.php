<?php

namespace App\Services\Haulmer;

use App\Models\HaulmerTransaccion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Abonos de las ventas con tarjeta por fecha de abono (cuándo se deposita en la cuenta bancaria).
 * Cada transacción trae en "abonos" una o más cuotas con su fecha; cada cuota se reparte la comisión en proporción a su monto.
 */
class HaulmerAbonos
{
    /** @return array{desde:string,hasta:string,serie:string,medio:string} */
    public static function filtros(array $f): array
    {
        $ok = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v);
        $desde = $ok($f['desde'] ?? null) ? $f['desde'] : now()->startOfMonth()->toDateString();
        $hasta = $ok($f['hasta'] ?? null) ? $f['hasta'] : now()->addDays(7)->toDateString();
        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        return ['desde' => $desde, 'hasta' => $hasta, 'serie' => (string) ($f['serie'] ?? ''), 'medio' => in_array($f['medio'] ?? '', ['debito', 'credito', 'otro'], true) ? $f['medio'] : ''];
    }

    /**
     * Una fila por cuota con abono dentro del rango.
     *
     * @return Collection<int,array<string,mixed>>
     */
    public static function cuotas(array $f): Collection
    {
        $f = self::filtros($f);
        $hoy = now()->toDateString();

        $q = HaulmerTransaccion::query()
            ->whereRaw("LOWER(haulmer_transacciones.estado) = 'completed'")
            ->where('haulmer_transacciones.medio', '!=', 'efectivo')
            ->whereDate('haulmer_transacciones.abono_fecha', '>=', $f['desde'])     // abono_fecha es la última cuota: si es anterior al rango, ninguna cae dentro
            ->whereDate('haulmer_transacciones.fecha_pago', '>=', Carbon::parse($f['desde'])->subMonths(24)->toDateString())
            ->when($f['serie'] !== '', fn ($x) => $x->where('haulmer_transacciones.serie', $f['serie']))
            ->when($f['medio'] !== '', fn ($x) => $x->where('haulmer_transacciones.medio', $f['medio']))
            ->leftJoin('pedido_encabezados as e', 'e.id', '=', 'haulmer_transacciones.pedido_id')
            ->select('haulmer_transacciones.*', 'e.caja_id as caja_id')
            ->orderBy('haulmer_transacciones.fecha_pago');

        $filas = collect();
        foreach ($q->get() as $t) {
            $abonos = collect((array) $t->abonos)->map(fn ($a) => [
                'fecha' => self::fecha($a['paymentDate'] ?? null), 'monto' => (float) ($a['amount'] ?? 0), 'cuota' => (int) ($a['installmentNumber'] ?? 1), 'id' => (string) ($a['reconciliationId'] ?? ''),
            ])->filter(fn ($a) => $a['fecha'] !== null)->values();
            if ($abonos->isEmpty()) {
                continue;
            }
            $total = $abonos->sum(fn ($a) => max(0, $a['monto']));
            foreach ($abonos as $a) {
                if ($a['fecha'] < $f['desde'] || $a['fecha'] > $f['hasta']) {
                    continue;
                }
                $bruto = $total > 0 ? max(0, $a['monto']) : (float) $t->monto / $abonos->count();
                $parte = $total > 0 ? $bruto / $total : 1 / $abonos->count();
                $comision = round((float) $t->comision * $parte, 2);
                $filas->push([
                    'fecha_abono' => $a['fecha'], 'abonado' => $a['fecha'] <= $hoy, 'cuota' => $a['cuota'], 'cuotas' => $abonos->count(),
                    'bruto' => $bruto, 'comision' => $comision, 'neto' => $bruto - $comision,
                    'id_abono' => $a['id'], 'tx_id' => $t->id, 'fecha_venta' => $t->fecha_pago, 'maquina' => $t->maquina, 'secuencia' => $t->secuencia,
                    'medio' => $t->medio, 'monto_venta' => (float) $t->monto, 'pedido_id' => $t->pedido_id, 'caja_id' => $t->caja_id,
                    'conciliacion' => $t->conciliacion, 'documento' => trim(($t->documento_tipo ? ucfirst($t->documento_tipo) . ' ' : '') . $t->documento_folio),
                ]);
            }
        }

        return $filas->sortBy([['fecha_abono', 'asc'], ['fecha_venta', 'asc']])->values();
    }

    /**
     * @param Collection<int,array<string,mixed>> $cuotas
     * @return array{dias:Collection,total:array<string,float|int>,abonado:float,por_abonar:float}
     */
    public static function resumen(Collection $cuotas): array
    {
        $dias = $cuotas->groupBy('fecha_abono')->map(fn ($g, $d) => [
            'fecha' => $d, 'n' => $g->pluck('tx_id')->unique()->count(), 'cuotas' => $g->count(), 'bruto' => $g->sum('bruto'), 'comision' => $g->sum('comision'), 'neto' => $g->sum('neto'),
            'abonado' => $d <= now()->toDateString(), 'debito' => $g->where('medio', 'debito')->sum('neto'), 'credito' => $g->where('medio', 'credito')->sum('neto'),
        ])->sortKeys()->values();

        return [
            'dias' => $dias,
            'total' => ['n' => $cuotas->pluck('tx_id')->unique()->count(), 'bruto' => $cuotas->sum('bruto'), 'comision' => $cuotas->sum('comision'), 'neto' => $cuotas->sum('neto')],
            'abonado' => (float) $cuotas->where('abonado', true)->sum('neto'),
            'por_abonar' => (float) $cuotas->where('abonado', false)->sum('neto'),
        ];
    }

    /** Tarjetas completadas de los últimos 60 días que aún no traen fecha de abono. */
    public static function sinFechaAbono(): array
    {
        $r = HaulmerTransaccion::whereRaw("LOWER(estado) = 'completed'")->where('medio', '!=', 'efectivo')->whereNull('abono_fecha')
            ->whereDate('fecha_pago', '>=', now()->subDays(60)->toDateString())->selectRaw('COUNT(*) n, COALESCE(SUM(monto),0) monto')->first();

        return ['n' => (int) $r->n, 'monto' => (float) $r->monto];
    }

    private static function fecha(?string $v): ?string
    {
        $v = trim((string) $v);

        return preg_match('/^\d{4}-\d{2}-\d{2}/', $v) ? substr($v, 0, 10) : null;
    }
}
