<?php

namespace App\Services\Haulmer;

use App\Models\HaulmerTransaccion;
use Illuminate\Support\Facades\DB;

/** Consultas para la pantalla: indicadores, medios de pago y grilla de ventas del POS. */
class HaulmerReporte
{
    public static function filtros(array $in): array
    {
        $fecha = fn ($v, $def) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? $v : $def;
        $desde = $fecha($in['desde'] ?? null, now()->toDateString());
        $hasta = $fecha($in['hasta'] ?? null, now()->toDateString());
        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        return [
            'desde' => $desde, 'hasta' => $hasta,
            'serie' => trim((string) ($in['serie'] ?? '')),
            'medio' => trim((string) ($in['medio'] ?? '')),
            'conciliacion' => trim((string) ($in['conciliacion'] ?? '')),
            'buscar' => trim((string) ($in['buscar'] ?? '')),
        ];
    }

    private static function base(array $f, bool $conBusqueda = true)
    {
        $t = 'haulmer_transacciones.';
        $q = HaulmerTransaccion::query()->whereBetween($t . 'fecha_pago', [$f['desde'] . ' 00:00:00', $f['hasta'] . ' 23:59:59']);
        if ($f['serie'] !== '') {
            $q->where($t . 'serie', $f['serie']);
        }
        if ($f['medio'] !== '') {
            $q->where($t . 'medio', $f['medio']);
        }
        if ($f['conciliacion'] === 'conciliada') {
            $q->whereIn($t . 'conciliacion', ['automatica', 'manual']);
        } elseif ($f['conciliacion'] !== '') {
            $q->where($t . 'conciliacion', $f['conciliacion']);
        }
        if ($conBusqueda && $f['buscar'] !== '') {
            $b = $f['buscar'];
            $q->where(function ($w) use ($b, $t) {
                $w->where($t . 'secuencia', 'like', "%{$b}%")->orWhere($t . 'documento_folio', 'like', "%{$b}%")->orWhere($t . 'sale_id', 'like', "%{$b}%");
                if (ctype_digit($b)) {
                    $w->orWhere($t . 'monto', (float) $b)->orWhere($t . 'pedido_id', (int) $b);
                }
            });
        }

        return $q;
    }

    /** Grilla: transacciones con los datos del pedido asociado. */
    public static function grilla(array $f, int $porPagina)
    {
        return self::base($f)
            ->leftJoin('pedido_encabezados as e', 'e.id', '=', 'haulmer_transacciones.pedido_id')
            ->select('haulmer_transacciones.*', 'e.caja_id as caja_id', 'e.total as pedido_total', 'e.documento_folio as pedido_folio', 'e.documento_tipo as pedido_doc_tipo')
            ->orderByDesc('haulmer_transacciones.fecha_pago')->orderByDesc('haulmer_transacciones.id')
            ->paginate($porPagina);
    }

    public static function todas(array $f)
    {
        return self::base($f)->leftJoin('pedido_encabezados as e', 'e.id', '=', 'haulmer_transacciones.pedido_id')
            ->select('haulmer_transacciones.*', 'e.caja_id as caja_id')->orderBy('haulmer_transacciones.fecha_pago')->get();
    }

    /** Indicadores del período (solo transacciones completadas suman en los totales). */
    public static function indicadores(array $f): array
    {
        $filas = self::base($f, false)->get(['serie', 'maquina', 'estado', 'medio', 'monto', 'comision', 'monto_sin_comision', 'conciliacion', 'fecha_pago']);
        $ok = $filas->filter(fn ($t) => strtolower((string) $t->estado) === 'completed');

        $suma = fn ($c) => [
            'n' => $c->count(), 'monto' => (float) $c->sum('monto'), 'comision' => (float) $c->sum('comision'),
            'neto' => (float) $c->sum(fn ($t) => $t->monto_sin_comision ?? ($t->monto - $t->comision)),
        ];

        $porMedio = [];
        foreach ($ok->groupBy(fn ($t) => $t->medio ?: 'otro') as $m => $c) {
            $porMedio[$m] = $suma($c);
        }
        $porMaquina = [];
        foreach ($ok->groupBy('serie') as $s => $c) {
            $porMaquina[$s] = $suma($c) + ['nombre' => $c->first()->maquina];
        }
        $porDia = [];
        foreach ($ok->groupBy(fn ($t) => $t->fecha_pago->toDateString())->sortKeys() as $d => $c) {
            $porDia[$d] = $suma($c);
        }

        $conc = $ok->filter(fn ($t) => in_array($t->conciliacion, ['automatica', 'manual'], true));
        $pend = $ok->filter(fn ($t) => $t->conciliacion === 'pendiente');
        $total = $suma($ok);

        return [
            'total' => $total,
            'ticket' => $total['n'] ? $total['monto'] / $total['n'] : 0,
            'no_completadas' => $filas->count() - $ok->count(),
            'por_medio' => $porMedio,
            'por_maquina' => $porMaquina,
            'por_dia' => $porDia,
            'conciliadas' => $suma($conc),
            'pendientes' => $suma($pend),
            'ignoradas' => $suma($ok->filter(fn ($t) => $t->conciliacion === 'ignorada')),
            'caja' => self::caja($f),
        ];
    }

    /**
     * Lo registrado en caja con medios que pasan por el POS (débito/crédito/tarjeta) en el período,
     * y las ventas que todavía no tienen transacción POS asociada.
     */
    public static function caja(array $f): array
    {
        $ini = $f['desde'] . ' 00:00:00';
        $fin = $f['hasta'] . ' 23:59:59';
        $enlazados = HaulmerTransaccion::query()->whereNotNull('pedido_id')->get(['pedido_id', 'pago_id'])
            ->mapWithKeys(fn ($u) => [$u->pedido_id . ':' . ($u->pago_id ?: '-') => true])->all();

        $filas = HaulmerConciliador::consultaCaja()
            ->whereBetween(DB::raw('COALESCE(p.fecha_transaccion, e.created_at)'), [$ini, $fin])
            ->whereIn(DB::raw('COALESCE(CAST(p.medio_pago AS VARCHAR(20)), CAST(e.medio_pago AS VARCHAR(20)))'), ['debito', 'credito', 'tarjeta'])
            ->get();

        $sinPos = $filas->reject(fn ($c) => isset($enlazados[$c->pedido_id . ':' . ($c->pago_id ?: '-')]));

        return [
            'n' => $filas->count(), 'monto' => (float) $filas->sum('monto'),
            'sin_pos_n' => $sinPos->count(), 'sin_pos_monto' => (float) $sinPos->sum('monto'),
            'sin_pos' => $sinPos->sortByDesc('fecha')->take(100)->values(),
        ];
    }
}
