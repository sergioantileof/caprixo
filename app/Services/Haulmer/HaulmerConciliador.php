<?php

namespace App\Services\Haulmer;

use App\Models\HaulmerTransaccion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Asocia cada transacción del POS con la venta registrada en caja (pedido_encabezados / pagos)
 * por medio de pago, monto y cercanía de hora, y deja el folio del documento en el pedido.
 */
class HaulmerConciliador
{
    /** Medios de pago de la caja que corresponden a cada medio del POS. */
    private const EQUIVALENTES = [
        'debito'   => ['debito', 'tarjeta'],
        'credito'  => ['credito', 'tarjeta'],
        'efectivo' => ['efectivo'],
        'otro'     => ['debito', 'credito', 'tarjeta', 'transferencia'],
    ];

    /** Medios que pasan por el POS con tarjeta: si la caja registró uno distinto al cobrado, igual se concilia (con aviso). */
    private const TARJETAS = ['debito', 'credito', 'tarjeta'];

    /** Consulta base: una fila por pago de caja (o por pedido, si no tiene pagos registrados). */
    public static function consultaCaja()
    {
        $anulado = (int) config('caja.estado_anulado', 10);

        return DB::table('pedido_encabezados as e')
            ->leftJoin('pagos as p', function ($j) use ($anulado) {
                $j->on('p.pedido_id', '=', 'e.id')->where('p.estado_id', '!=', $anulado);
            })
            ->where('e.estado_id', '!=', $anulado)
            ->selectRaw('e.id AS pedido_id, p.id AS pago_id, e.caja_id, e.documento_tipo, e.documento_folio,
                COALESCE(p.monto, e.total) AS monto,
                COALESCE(CAST(p.medio_pago AS VARCHAR(20)), CAST(e.medio_pago AS VARCHAR(20))) AS medio,
                COALESCE(p.fecha_transaccion, e.created_at) AS fecha');
    }

    /** Folio de la transacción según el campo configurado (sequenceNumber por defecto). */
    public static function folioDe(HaulmerTransaccion $t): ?string
    {
        $campo = (string) config('haulmer.folio_campo', 'sequenceNumber');
        $v = data_get((array) $t->bruto, $campo);
        $v = is_scalar($v) ? trim((string) $v) : '';

        return ($v === '' || strtoupper($v) === 'N/A') ? null : mb_substr($v, 0, 30);
    }

    /**
     * Concilia las transacciones pendientes (por defecto las de los últimos días).
     *
     * @return array{conciliadas:int,pendientes:int,medios_corregidos:int}
     */
    public static function conciliar(?string $desde = null, ?string $hasta = null): array
    {
        $desde ??= now()->subDays((int) config('haulmer.conciliacion.dias_atras', 7))->toDateString();
        $hasta ??= now()->toDateString();
        $margen = (int) config('haulmer.conciliacion.ventana_minutos', 30);

        $txs = HaulmerTransaccion::query()
            ->where('conciliacion', 'pendiente')->whereRaw("LOWER(estado) = 'completed'")
            ->whereBetween('fecha_pago', [$desde . ' 00:00:00', $hasta . ' 23:59:59'])
            ->orderBy('fecha_pago')->get();

        // Pagos de caja ya asociados (no se pueden usar dos veces)
        $usados = [];
        foreach (HaulmerTransaccion::query()->whereNotNull('pedido_id')->get(['pedido_id', 'pago_id']) as $u) {
            $usados[self::llave($u->pedido_id, $u->pago_id)] = true;
        }

        // Todas las parejas posibles, ordenadas por cercanía de hora
        $parejas = [];
        foreach ($txs as $t) {
            $f = Carbon::parse($t->fecha_pago);
            $estrictos = self::EQUIVALENTES[$t->medio ?? 'otro'] ?? self::EQUIVALENTES['otro'];
            // Una venta con tarjeta puede haberse anotado en caja como débito siendo crédito (o al revés)
            $medios = in_array($t->medio, ['debito', 'credito'], true) ? self::TARJETAS : $estrictos;

            $cands = self::consultaCaja()
                ->whereRaw('COALESCE(p.monto, e.total) = ?', [(int) round($t->monto)])
                ->whereIn(DB::raw('COALESCE(CAST(p.medio_pago AS VARCHAR(20)), CAST(e.medio_pago AS VARCHAR(20)))'), $medios)
                ->whereBetween(DB::raw('COALESCE(p.fecha_transaccion, e.created_at)'), [$f->copy()->subMinutes($margen)->format('Y-m-d H:i:s'), $f->copy()->addMinutes($margen)->format('Y-m-d H:i:s')])
                ->get();

            foreach ($cands as $c) {
                $dif = (int) round(abs(Carbon::parse($f)->diffInSeconds(Carbon::parse($c->fecha), false)) / 60);
                $parejas[] = ['rel' => in_array($c->medio, $estrictos, true) ? 0 : 1, 'dif' => $dif, 'fecha' => $f->timestamp, 'tx' => $t, 'c' => $c];
            }
        }
        // Primero las que coinciden también en el medio de pago; después las de medio distinto
        usort($parejas, fn ($a, $b) => [$a['rel'], $a['dif'], $a['fecha']] <=> [$b['rel'], $b['dif'], $b['fecha']]);

        $hechas = [];
        $n = 0;
        foreach ($parejas as $p) {
            $llave = self::llave($p['c']->pedido_id, $p['c']->pago_id);
            if (isset($hechas[$p['tx']->id]) || isset($usados[$llave])) {
                continue;
            }
            self::asociar($p['tx'], (int) $p['c']->pedido_id, $p['c']->pago_id ? (int) $p['c']->pago_id : null, 'automatica', $p['dif']);
            $hechas[$p['tx']->id] = true;
            $usados[$llave] = true;
            $n++;
        }

        $corregidos = self::corregirConciliadas($desde, $hasta);

        return ['conciliadas' => $n, 'pendientes' => $txs->count() - $n, 'medios_corregidos' => $corregidos];
    }

    /** Une la transacción con el pedido y deja el folio del documento en el pedido. */
    public static function asociar(HaulmerTransaccion $t, int $pedidoId, ?int $pagoId, string $modo, ?int $difMinutos = null, ?int $userId = null): void
    {
        DB::transaction(function () use ($t, $pedidoId, $pagoId, $modo, $difMinutos, $userId) {
            $tipo = $t->documento_tipo ?: (string) config('haulmer.documento_tipo', 'boleta');

            [$obs, $medioOriginal] = self::aplicarMedioPos($t, $pedidoId, $pagoId);
            $folio = $t->documento_folio ?: self::folioDe($t);

            $t->update([
                'conciliacion' => $modo, 'pedido_id' => $pedidoId, 'pago_id' => $pagoId, 'diferencia_minutos' => $difMinutos,
                'conciliada_at' => now(), 'conciliada_por' => $userId, 'documento_tipo' => $tipo, 'documento_folio' => $folio, 'observacion' => $obs, 'medio_caja_original' => $medioOriginal,
            ]);

            if ($folio) {
                $ped = DB::table('pedido_encabezados')->where('id', $pedidoId)->first(['documento_folio', 'documento_origen']);
                // No se pisa un folio ingresado a mano
                if ($ped && (!$ped->documento_folio || $ped->documento_origen === 'haulmer')) {
                    DB::table('pedido_encabezados')->where('id', $pedidoId)->update([
                        'documento_tipo' => $tipo, 'documento_folio' => $folio, 'documento_origen' => 'haulmer', 'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    /** Deshace la asociación (y quita el folio del pedido si lo había puesto este proceso). */
    public static function desasociar(HaulmerTransaccion $t): void
    {
        DB::transaction(function () use ($t) {
            if ($t->pedido_id) {
                DB::table('pedido_encabezados')->where('id', $t->pedido_id)->where('documento_origen', 'haulmer')
                    ->where('documento_folio', $t->documento_folio)
                    ->update(['documento_tipo' => null, 'documento_folio' => null, 'documento_origen' => null, 'updated_at' => now()]);
            }
            self::revertirMedio($t);
            $t->update(['conciliacion' => 'pendiente', 'pedido_id' => null, 'pago_id' => null, 'diferencia_minutos' => null, 'conciliada_at' => null, 'conciliada_por' => null, 'observacion' => null, 'medio_caja_original' => null]);
        });
    }

    /**
     * El POS manda: si la venta quedó en caja con otro medio de tarjeta, se iguala al del POS
     * en pedido_encabezados y pagos. Devuelve [observación, medio original de caja o null].
     *
     * @return array{0:?string,1:?string}
     */
    private static function aplicarMedioPos(HaulmerTransaccion $t, int $pedidoId, ?int $pagoId): array
    {
        $q = self::consultaCaja()->where('e.id', $pedidoId);
        if ($pagoId) {
            $q->where('p.id', $pagoId);
        }
        $fila = $q->first();
        $medioCaja = $fila?->medio;
        $pos = $t->medio;

        if (!$fila || !$medioCaja || $medioCaja === $pos) {
            return [null, null];
        }
        $esperados = self::EQUIVALENTES[$pos ?? 'otro'] ?? self::EQUIVALENTES['otro'];
        $aplica = in_array($pos, ['debito', 'credito'], true) && in_array($medioCaja, self::TARJETAS, true);

        if (!$aplica) {
            return [in_array($medioCaja, $esperados, true) ? null : 'Medio distinto: en caja «' . $medioCaja . '», en el POS «' . ($pos ?? 'otro') . '»', null];
        }
        if (!config('haulmer.corregir_medio', true)) {
            return ['Medio distinto: en caja «' . $medioCaja . '», en el POS «' . $pos . '»', null];
        }

        $anulado = (int) config('caja.estado_anulado', 10);
        $activos = DB::table('pagos')->where('pedido_id', $pedidoId)->where('estado_id', '!=', $anulado);
        $nPagos = (clone $activos)->count();

        if ($pagoId) {
            DB::table('pagos')->where('id', $pagoId)->update(['medio_pago' => $pos, 'updated_at' => now()]);
        } elseif ($nPagos === 1) {
            (clone $activos)->update(['medio_pago' => $pos, 'updated_at' => now()]);
        }
        // En pedidos con un solo pago (o sin pagos) el medio del pedido es el mismo; con pago dividido no se toca
        if ($nPagos <= 1) {
            DB::table('pedido_encabezados')->where('id', $pedidoId)->update(['medio_pago' => $pos, 'updated_at' => now()]);
        }

        $cerrada = $fila->caja_id && DB::table('cajas')->where('id', $fila->caja_id)->where('estado', 'cerrada')->exists();

        return ['Medio corregido según el POS: «' . $medioCaja . '» → «' . $pos . '»'
            . ($cerrada ? ' (la caja ' . $fila->caja_id . ' ya estaba cerrada: su cierre guardado no se recalcula)' : ''), $medioCaja];
    }

    /** Deshace la igualación del medio de pago (si se quita la asociación). */
    private static function revertirMedio(HaulmerTransaccion $t): void
    {
        if (!$t->medio_caja_original || !$t->pedido_id) {
            return;
        }
        $anulado = (int) config('caja.estado_anulado', 10);
        $pagos = DB::table('pagos')->where('pedido_id', $t->pedido_id)->where('estado_id', '!=', $anulado)->where('medio_pago', $t->medio);
        if ($t->pago_id) {
            $pagos->where('id', $t->pago_id);
        }
        $pagos->update(['medio_pago' => $t->medio_caja_original, 'updated_at' => now()]);
        DB::table('pedido_encabezados')->where('id', $t->pedido_id)->where('medio_pago', $t->medio)
            ->update(['medio_pago' => $t->medio_caja_original, 'updated_at' => now()]);
    }

    /** Aplica la regla «el POS manda» a transacciones ya conciliadas que quedaron con medio distinto. */
    public static function corregirConciliadas(string $desde, string $hasta): int
    {
        $n = 0;
        $txs = HaulmerTransaccion::query()
            ->whereIn('conciliacion', ['automatica', 'manual'])->whereNotNull('pedido_id')->whereNull('medio_caja_original')->whereNotNull('observacion')
            ->whereIn('medio', ['debito', 'credito'])
            ->whereBetween('fecha_pago', [$desde . ' 00:00:00', $hasta . ' 23:59:59'])->get();

        foreach ($txs as $t) {
            DB::transaction(function () use ($t, &$n) {
                [$obs, $orig] = self::aplicarMedioPos($t, (int) $t->pedido_id, $t->pago_id ? (int) $t->pago_id : null);
                if ($orig) {
                    $t->update(['observacion' => $obs, 'medio_caja_original' => $orig]);
                    $n++;
                }
            });
        }

        return $n;
    }

    /** Ventas de caja que podrían corresponder a una transacción (para asociar a mano). */
    public static function candidatos(HaulmerTransaccion $t, int $horas = 6)
    {
        $f = Carbon::parse($t->fecha_pago);
        $medios = in_array($t->medio, ['debito', 'credito'], true) ? self::TARJETAS : (self::EQUIVALENTES[$t->medio ?? 'otro'] ?? self::EQUIVALENTES['otro']);
        $usados = HaulmerTransaccion::query()->whereNotNull('pedido_id')->where('id', '!=', $t->id)->get(['pedido_id', 'pago_id'])
            ->mapWithKeys(fn ($u) => [self::llave($u->pedido_id, $u->pago_id) => true])->all();

        return self::consultaCaja()
            ->whereIn(DB::raw('COALESCE(CAST(p.medio_pago AS VARCHAR(20)), CAST(e.medio_pago AS VARCHAR(20)))'), $medios)
            ->whereBetween(DB::raw('COALESCE(p.fecha_transaccion, e.created_at)'), [$f->copy()->subHours($horas)->format('Y-m-d H:i:s'), $f->copy()->addHours($horas)->format('Y-m-d H:i:s')])
            ->get()
            ->reject(fn ($c) => isset($usados[self::llave($c->pedido_id, $c->pago_id)]))
            ->sortBy(fn ($c) => [((int) round($c->monto) === (int) round($t->monto)) ? 0 : 1, abs(Carbon::parse($c->fecha)->timestamp - $f->timestamp)])
            ->take(15)->values();
    }

    private static function llave($pedidoId, $pagoId): string
    {
        return $pedidoId . ':' . ($pagoId ?: '-');
    }
}
