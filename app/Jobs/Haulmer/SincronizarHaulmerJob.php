<?php

namespace App\Jobs\Haulmer;

use App\Services\Haulmer\HaulmerSincronizador;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Sincronización pedida desde la pantalla («Sincronizar ahora»), sin importar el horario. */
class SincronizarHaulmerJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 3600;

    public function __construct(public ?string $desde = null, public ?string $hasta = null)
    {
    }

    public function handle(): void
    {
        HaulmerSincronizador::ejecutar($this->desde, $this->hasta);
    }
}
