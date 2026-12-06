<?php

namespace App\Console\Commands;

use App\Services\Haulmer\HaulmerSincronizador;
use Illuminate\Console\Command;

class SincronizarHaulmer extends Command
{
    protected $signature = 'haulmer:sincronizar {--desde= : Fecha inicial (YYYY-MM-DD)} {--hasta= : Fecha final (YYYY-MM-DD)} {--forzar : Ejecutar aunque esté fuera del horario}';
    protected $description = 'Lee las ventas de las máquinas POS Haulmer, las guarda y las concilia con la caja';

    public function handle(): int
    {
        if (!$this->option('forzar') && !$this->option('desde') && !HaulmerSincronizador::dentroDeHorario()) {
            $this->line('Fuera del horario configurado: no se ejecuta.');

            return self::SUCCESS;
        }

        $r = HaulmerSincronizador::ejecutar($this->option('desde'), $this->option('hasta'));
        $this->info("Nuevas: {$r['nuevas']} · actualizadas: {$r['actualizadas']} · conciliadas: {$r['conciliadas']}");
        foreach ($r['errores'] as $e) {
            $this->error($e);
        }

        return $r['errores'] ? self::FAILURE : self::SUCCESS;
    }
}
