<?php

namespace App\Console\Commands;

use App\Jobs\Facturas\ProcesarFacturaCarga;
use App\Models\FacturaCarga;
use App\Services\Facturas\FacturaCargaService;
use Illuminate\Console\Command;

/**
 * Mantenimiento de la cola de facturas.
 *  php artisan facturas:procesar --atascadas   reencola las que quedaron "transcribiendo" sin avanzar
 *  php artisan facturas:procesar --ahora       transcribe aquí mismo (sin worker) las que están en cola
 * Se puede programar cada 5 minutos con --atascadas.
 */
class FacturasProcesar extends Command
{
    protected $signature = 'facturas:procesar {--atascadas : Reencola las atascadas} {--ahora : Procesa en este proceso las que están en cola} {--limite=20 : Máximo con --ahora}';
    protected $description = 'Reencola cargas atascadas o transcribe en línea las pendientes';

    public function handle(FacturaCargaService $svc): int
    {
        if ($this->option('atascadas')) {
            $n = 0;
            foreach ($svc->atascadas() as $c) {
                $svc->reintentar($c, (int) ($c->user_id));
                $n++;
            }
            $this->info("{$n} carga(s) atascadas reenviadas a la cola.");
        }

        if ($this->option('ahora')) {
            $cargas = FacturaCarga::where('estado', FacturaCarga::EN_COLA)->orderBy('id')->limit((int) $this->option('limite'))->get();
            $this->info($cargas->count() . ' carga(s) por transcribir.');
            foreach ($cargas as $c) {
                ProcesarFacturaCarga::dispatchSync($c->id);
                $c->refresh();
                $this->line("#{$c->id} → {$c->estado}" . ($c->estado === FacturaCarga::ERROR ? ': ' . $c->error_mensaje : ''));
            }
        }

        if (!$this->option('atascadas') && !$this->option('ahora')) {
            $this->warn('Indica --atascadas y/o --ahora.');
        }

        return self::SUCCESS;
    }
}
