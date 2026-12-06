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

    /** Ventas de caja cobradas en el rango (mismo criterio que la caja: pagos cobrados, o pedidos sin pagos ya confirmados). */
    private static function filasCaja(string $desde, string $hasta)
    {
        $pagado = (int) config('caja.estado_pagado', 8);
        $estados = array_map('intval', (array) config('stock.ventas_estados', [5, 6, 7, 8]));

        return HaulmerConciliador::consultaCaja()
            ->where(function ($w) use ($pagado, $estados) {
                $w->where('p.estado_id', $pagado)->orWhere(fn ($x) => $x->whereNull('p.id')->whereIn('e.estado_id', $estados));
            })
            ->whereBetween(DB::raw('COALESCE(p.fecha_transaccion, e.created_at)'), [$desde . ' 00:00:00', $hasta . ' 23:59:59'])
            ->get();
    }

    /**
     * Cuadratura POS vs caja por medio de pago para el período (no depende de los filtros de la grilla).
     * Solo se comparan los medios que pasan por el POS (débito, crédito, efectivo); los demás se muestran como referencia.
     */
    public static function cuadratura(array $f): array
    {
        $comparables = ['debito', 'credito', 'efectivo', 'otro'];

        $pos = [];
        $txs = HaulmerTransaccion::query()->whereBetween('fecha_pago', [$f['desde'] . ' 00:00:00', $f['hasta'] . ' 23:59:59'])
            ->whereRaw("LOWER(estado) = 'completed'")->get(['medio', 'monto']);
        foreach ($txs->groupBy(fn ($t) => $t->medio ?: 'otro') as $m => $c) {
            $pos[$m] = ['n' => $c->count(), 'monto' => (float) $c->sum('monto')];
        }

        $caja = [];
        foreach (self::filasCaja($f['desde'], $f['hasta'])->groupBy('medio') as $m => $c) {
            // «tarjeta» sin especificar se muestra aparte; el resto usa el nombre del medio
            $caja[$m] = ['n' => $c->count(), 'monto' => (float) $c->sum('monto')];
        }

        $orden = array_merge($comparables, ['tarjeta'], array_diff(array_keys($caja), $comparables, ['tarjeta']));
        $filas = [];
        foreach (array_unique($orden) as $m) {
            if (!isset($pos[$m]) && !isset($caja[$m])) {
                continue;
            }
            $p = $pos[$m] ?? ['n' => 0, 'monto' => 0.0];
            $c = $caja[$m] ?? ['n' => 0, 'monto' => 0.0];
            $comp = in_array($m, $comparables, true) || $m === 'tarjeta';
            $filas[$m] = ['pos' => $p, 'caja' => $c, 'dif' => $comp ? $p['monto'] - $c['monto'] : null, 'comparable' => $comp];
        }

        $totPos = array_sum(array_map(fn ($r) => $r['pos']['monto'], $filas));
        $totCaja = array_sum(array_map(fn ($r) => $r['comparable'] ? $r['caja']['monto'] : 0, $filas));

        return ['filas' => $filas, 'pos' => $totPos, 'caja' => $totCaja, 'dif' => $totPos - $totCaja];
    }

    /**
     * Ventas de caja (tarjeta y efectivo) del período que todavía no tienen una transacción POS asociada.
     */
    public static function caja(array $f): array
    {
        $enlazados = HaulmerTransaccion::query()->whereNotNull('pedido_id')->get(['pedido_id', 'pago_id'])
            ->mapWithKeys(fn ($u) => [$u->pedido_id . ':' . ($u->pago_id ?: '-') => true])->all();

        $filas = self::filasCaja($f['desde'], $f['hasta'])->filter(fn ($c) => in_array($c->medio, ['debito', 'credito', 'tarjeta', 'efectivo'], true));
        $sinPos = $filas->reject(fn ($c) => isset($enlazados[$c->pedido_id . ':' . ($c->pago_id ?: '-')]));

        return [
            'n' => $filas->count(), 'monto' => (float) $filas->sum('monto'),
            'sin_pos_n' => $sinPos->count(), 'sin_pos_monto' => (float) $sinPos->sum('monto'),
            'sin_pos' => $sinPos->sortByDesc('fecha')->take(100)->values(),
        ];
    }
}
