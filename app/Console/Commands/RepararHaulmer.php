<?php

namespace App\Console\Commands;

use App\Models\HaulmerTransaccion;
use App\Services\Haulmer\HaulmerConciliador;
use App\Services\Haulmer\HaulmerReparador;
use Illuminate\Console\Command;

class RepararHaulmer extends Command
{
    protected $signature = 'haulmer:reparar {--simular : Solo muestra lo que haría, sin modificar nada} {--duplicados : Muestra el detalle de las transacciones repetidas (hora original de la API, estado, etc.)} {--diagnostico : Muestra cuántas transacciones hay por día y cuántas están repetidas}';
    protected $description = 'Corrige las fechas de las transacciones POS (UTC → hora local), unifica claves y elimina duplicados';

    public function handle(): int
    {
        if ($this->option('duplicados')) {
            return $this->duplicados();
        }
        if ($this->option('diagnostico')) {
            return $this->diagnostico();
        }
        $simular = (bool) $this->option('simular');
        $r = HaulmerReparador::ejecutar($simular, null, fn ($m) => $this->line($m));

        if (!$simular && $r['desde']) {
            $c = HaulmerConciliador::conciliar(substr($r['desde'], 0, 10), substr($r['hasta'], 0, 10));
            $this->info('Re-conciliación: ' . json_encode($c));
        }
        $this->info(($simular ? '[SIMULACIÓN] ' : '') . "Fechas corregidas: {$r['fechas']} · duplicados eliminados: {$r['duplicados']} (desasociados de un pedido: {$r['desasociadas']})");

        return self::SUCCESS;
    }

    private function diagnostico(): int
    {
        $this->line('Zona de la app: ' . config('app.timezone') . ' · zona de la API: ' . config('haulmer.zona_api') . ' · hora ahora: ' . now()->format('Y-m-d H:i:s'));
        $filas = HaulmerTransaccion::orderBy('id')->get();
        $this->table(['Día (fecha_pago)', 'Transacciones', 'Monto', 'Pendientes'], $filas->groupBy(fn ($t) => $t->fecha_pago->toDateString())->sortKeys()->map(fn ($g, $d) => [$d, $g->count(), $g->sum('monto'), $g->where('conciliacion', 'pendiente')->count()])->values()->all());

        $dups = $filas->filter(fn ($t) => $t->sale_id || $t->secuencia)->groupBy(fn ($t) => implode('|', [$t->serie, $t->sale_id, $t->secuencia, number_format((float) $t->monto, 2, '.', ''), $t->tipo]))->filter(fn ($g) => $g->count() > 1);
        $this->info('Grupos repetidos: ' . $dups->count() . ' (filas sobrantes: ' . $dups->sum(fn ($g) => $g->count() - 1) . ')');

        $sinId = $filas->filter(fn ($t) => !$t->sale_id && !$t->secuencia)->count();
        $this->line("Filas sin saleId ni secuencia: {$sinId}");

        $this->line('Muestra de las 8 últimas: valor original de la API → fecha guardada');
        foreach ($filas->sortByDesc('id')->take(8) as $t) {
            $this->line("#{$t->id} {$t->secuencia} \${$t->monto}: " . ($t->bruto['paymentDataTime'] ?? '?') . ' → ' . $t->fecha_pago->format('Y-m-d H:i:s') . " [{$t->conciliacion}] creada {$t->created_at}");
        }

        return self::SUCCESS;
    }

    private function duplicados(): int
    {
        $filas = HaulmerTransaccion::orderBy('id')->get();
        $grupos = $filas->filter(fn ($t) => $t->sale_id || $t->secuencia)->groupBy(fn ($t) => implode('|', [$t->serie, $t->sale_id, $t->secuencia, number_format((float) $t->monto, 2, '.', ''), $t->tipo]))->filter(fn ($g) => $g->count() > 1);

        $deltas = [];
        foreach ($grupos as $g) {
            $ts = $g->map(fn ($t) => strtotime((string) ($t->bruto['paymentDataTime'] ?? $t->fecha_pago)))->all();
            $d = (int) round((max($ts) - min($ts)) / 60);
            $deltas[$d] = ($deltas[$d] ?? 0) + 1;
        }
        ksort($deltas);
        $this->info('Grupos repetidos: ' . $grupos->count() . ' · diferencia en minutos entre las horas originales de la API dentro de cada grupo (minutos => grupos):');
        $this->line(json_encode($deltas));

        $this->line('Detalle (primeros 15 grupos):');
        foreach ($grupos->take(15) as $g) {
            $this->line('--- ' . $g->first()->maquina . ' secuencia ' . $g->first()->secuencia . ' $' . $g->first()->monto . ' ' . $g->first()->tipo);
            foreach ($g as $t) {
                $this->line("   #{$t->id} API=" . ($t->bruto['paymentDataTime'] ?? '?') . " guardada={$t->fecha_pago} estado={$t->estado} [{$t->conciliacion}] creada={$t->created_at}");
            }
        }

        return self::SUCCESS;
    }
}
