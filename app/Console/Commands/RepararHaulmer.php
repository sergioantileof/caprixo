<?php

namespace App\Console\Commands;

use App\Models\HaulmerTransaccion;
use App\Services\Haulmer\HaulmerConciliador;
use App\Services\Haulmer\HaulmerSincronizador;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RepararHaulmer extends Command
{
    protected $signature = 'haulmer:reparar {--simular : Solo muestra lo que haría, sin modificar nada}';
    protected $description = 'Corrige las fechas de las transacciones POS (UTC → hora local), unifica claves y elimina duplicados';

    public function handle(): int
    {
        $simular = (bool) $this->option('simular');
        $fechas = $dups = $omitidos = 0;
        $rangoMin = $rangoMax = null;

        // 1) Fechas y claves, recalculadas desde el JSON original de la API (se puede repetir sin efecto)
        foreach (HaulmerTransaccion::orderBy('id')->cursor() as $t) {
            $rep = (array) $t->bruto;
            $f = null;
            if (!empty($rep['paymentDataTime'])) {
                $f = HaulmerSincronizador::fechaLocal($rep['paymentDataTime']);
                if ($f !== $t->fecha_pago?->format('Y-m-d H:i:s')) {
                    $fechas++;
                    $this->line("#{$t->id}: {$t->fecha_pago} → {$f}");
                    if (!$simular) {
                        $t->fecha_pago = $f;
                    }
                }
            }
            $fx = $simular ? ($f ?? $t->fecha_pago->format('Y-m-d H:i:s')) : $t->fecha_pago->format('Y-m-d H:i:s');
            $rangoMin = min($rangoMin ?? $fx, $fx);
            $rangoMax = max($rangoMax ?? $fx, $fx);
            if (!$simular) {
                $t->saveQuietly();
            }
        }

        // 2) Duplicados: misma máquina, venta, secuencia, monto y tipo
        $grupos = HaulmerTransaccion::orderBy('id')->get()->groupBy(fn ($t) => implode('|', [$t->serie, $t->sale_id, $t->secuencia, number_format((float) $t->monto, 2, '.', ''), $t->tipo]))
            ->filter(fn ($g, $k) => $g->count() > 1 && ($g->first()->sale_id || $g->first()->secuencia));

        foreach ($grupos as $g) {
            $conciliadas = $g->filter(fn ($t) => $t->conciliacion !== 'pendiente' && $t->pedido_id);
            if ($conciliadas->count() > 1) {
                $omitidos++;
                $this->warn('Grupo con varias conciliadas (revisar a mano): ids ' . $g->pluck('id')->implode(', '));
                continue;
            }
            $conservar = $conciliadas->first() ?? $g->first();
            foreach ($g->where('id', '!=', $conservar->id) as $sobra) {
                $dups++;
                $this->line("Duplicado #{$sobra->id} de #{$conservar->id} ({$sobra->secuencia} \${$sobra->monto})");
                if (!$simular) {
                    $sobra->delete();
                }
            }
        }

        // 3) Claves nuevas y re-conciliación
        if (!$simular) {
            foreach (HaulmerTransaccion::orderBy('id')->cursor() as $t) {
                $nueva = HaulmerSincronizador::claveDe((string) $t->serie, trim((string) $t->sale_id), trim((string) $t->secuencia), $t->fecha_pago->format('Y-m-d H:i:s'), number_format((float) $t->monto, 2, '.', ''), (string) $t->tipo);
                if ($nueva !== $t->clave && !HaulmerTransaccion::where('clave', $nueva)->where('id', '!=', $t->id)->exists()) {
                    DB::table('haulmer_transacciones')->where('id', $t->id)->update(['clave' => $nueva]);
                }
            }
            if ($rangoMin) {
                $r = HaulmerConciliador::conciliar(substr($rangoMin, 0, 10), substr($rangoMax, 0, 10));
                $this->info('Re-conciliación: ' . json_encode($r));
            }
        }

        $this->info(($simular ? '[SIMULACIÓN] ' : '') . "Fechas corregidas: {$fechas} · duplicados eliminados: {$dups} · grupos para revisar: {$omitidos}");

        return self::SUCCESS;
    }
}
