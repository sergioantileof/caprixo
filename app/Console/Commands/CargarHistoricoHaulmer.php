<?php

namespace App\Console\Commands;

use App\Models\HaulmerTransaccion;
use App\Services\Haulmer\HaulmerSincronizador;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class CargarHistoricoHaulmer extends Command
{
    protected $signature = 'haulmer:historico {--desde= : Fecha inicial (YYYY-MM-DD). Por defecto config haulmer.historico_desde (2026-10-01)} {--hasta= : Fecha final (YYYY-MM-DD). Por defecto hoy}';
    protected $description = 'Carga el historial de ventas de las máquinas POS Haulmer desde una fecha y lo concilia con la caja (se puede repetir sin duplicar)';

    public function handle(): int
    {
        $desde = (string) ($this->option('desde') ?: config('haulmer.historico_desde', '2026-10-01'));
        $hasta = (string) ($this->option('hasta') ?: now()->toDateString());

        foreach ([$desde, $hasta] as $f) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) || Carbon::createFromFormat('Y-m-d', $f)->format('Y-m-d') !== $f) {
                $this->error("Fecha no válida: {$f} (usa YYYY-MM-DD).");

                return self::FAILURE;
            }
        }
        if ($desde > $hasta) {
            $this->error('La fecha inicial no puede ser posterior a la final.');

            return self::FAILURE;
        }

        $antes = HaulmerTransaccion::count();
        $this->info("Cargando histórico {$desde} a {$hasta} de " . count((array) config('haulmer.series')) . ' máquina(s)…');

        $r = HaulmerSincronizador::ejecutar($desde, $hasta, fn ($m) => $this->line($m));

        $this->newLine();
        $this->info("Listo. Nuevas: {$r['nuevas']} · ya existentes (no se duplican): {$r['actualizadas']} · conciliadas: {$r['conciliadas']}");
        $this->line('Transacciones guardadas: ' . $antes . ' → ' . HaulmerTransaccion::count());
        foreach ($r['errores'] as $e) {
            $this->error($e);
        }

        return $r['errores'] ? self::FAILURE : self::SUCCESS;
    }
}
