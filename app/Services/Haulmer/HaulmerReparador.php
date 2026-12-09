<?php

namespace App\Services\Haulmer;

use App\Models\HaulmerTransaccion;
use Illuminate\Support\Facades\DB;

/**
 * Deja las transacciones POS consistentes: fecha a hora local (desde el JSON original), clave estable y sin duplicados.
 * Es idempotente: se puede ejecutar todas las veces que se quiera, y se ejecuta sola en cada sincronización.
 */
class HaulmerReparador
{
    /**
     * @param string|null $desdeActualizacion solo filas modificadas desde esa fecha (null = toda la tabla)
     * @return array{fechas:int,duplicados:int,desasociadas:int,desde:?string,hasta:?string}
     */
    public static function ejecutar(bool $simular = false, ?string $desdeActualizacion = null, ?callable $log = null): array
    {
        $log ??= fn ($m) => null;
        $r = ['fechas' => 0, 'duplicados' => 0, 'desasociadas' => 0, 'desde' => null, 'hasta' => null];

        // 1) Fecha local recalculada desde el JSON original
        $q = HaulmerTransaccion::query()->orderBy('id');
        $desdeActualizacion && $q->where('updated_at', '>=', $desdeActualizacion);
        foreach ($q->cursor() as $t) {
            $rep = (array) $t->bruto;
            $actual = $t->fecha_pago?->format('Y-m-d H:i:s');
            $f = !empty($rep['paymentDataTime']) ? HaulmerSincronizador::fechaLocal($rep['paymentDataTime']) : $actual;
            if (HaulmerSincronizador::esFutura((string) $f)) {
                // Fecha imposible (futuro): se usa la hora en que se leyó por primera vez
                $ref = $t->created_at && !HaulmerSincronizador::esFutura($t->created_at->format('Y-m-d H:i:s')) ? $t->created_at : now();
                $f = $ref->format('Y-m-d H:i:s');
            }
            if ($f !== $actual) {
                $r['fechas']++;
                $log("#{$t->id}: fecha {$actual} → {$f}");
                if (!$simular) {
                    $t->fecha_pago = $f;
                    $t->saveQuietly();
                }
            }
            $r['desde'] = min($r['desde'] ?? $f, $f);
            $r['hasta'] = max($r['hasta'] ?? $f, $f);
        }
        if ($simular && !$r['desde']) {
            return $r;
        }

        // 2) Duplicados: misma máquina, venta, secuencia, monto y tipo
        $filas = HaulmerTransaccion::orderBy('id')->get();
        $grupos = $filas->filter(fn ($t) => $t->sale_id || $t->secuencia)
            ->groupBy(fn ($t) => implode('|', [$t->serie, $t->sale_id, $t->secuencia, number_format((float) $t->monto, 2, '.', ''), $t->tipo]))
            ->filter(fn ($g) => $g->count() > 1);

        foreach ($grupos as $g) {
            $conciliadas = $g->filter(fn ($t) => $t->conciliacion !== 'pendiente' && $t->pedido_id);
            $conservar = $conciliadas->first() ?? $g->first();
            foreach ($g->where('id', '!=', $conservar->id) as $sobra) {
                $r['duplicados']++;
                $log("Duplicado #{$sobra->id} de #{$conservar->id} ({$sobra->secuencia} \${$sobra->monto})");
                if ($simular) {
                    continue;
                }
                if ($sobra->pedido_id) {
                    // Estaba conciliado con otro pedido: se suelta antes de eliminarlo
                    HaulmerConciliador::desasociar($sobra);
                    $r['desasociadas']++;
                }
                $sobra->delete();
            }
        }

        // 3) Clave estable
        if (!$simular) {
            foreach (HaulmerTransaccion::orderBy('id')->cursor() as $t) {
                $nueva = HaulmerSincronizador::claveDe((string) $t->serie, trim((string) $t->sale_id), trim((string) $t->secuencia), $t->fecha_pago->format('Y-m-d H:i:s'), number_format((float) $t->monto, 2, '.', ''), (string) $t->tipo);
                if ($nueva !== $t->clave && !HaulmerTransaccion::where('clave', $nueva)->where('id', '!=', $t->id)->exists()) {
                    DB::table('haulmer_transacciones')->where('id', $t->id)->update(['clave' => $nueva]);
                }
            }
        }

        return $r;
    }
}
