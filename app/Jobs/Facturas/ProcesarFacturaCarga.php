<?php

namespace App\Jobs\Facturas;

use App\Models\FacturaCarga;
use App\Services\Facturas\FacturaCargaService;
use App\Services\Facturas\TranscripcionException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/** Transcribe una factura en segundo plano. Reintenta errores de red o saturación; los demás quedan "con error". */
class ProcesarFacturaCarga implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 180;

    public function __construct(public int $cargaId)
    {
    }

    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(FacturaCargaService $svc): void
    {
        $carga = FacturaCarga::find($this->cargaId);
        if (!$carga) {
            return;
        }

        try {
            $svc->procesar($carga->refresh());
        } catch (TranscripcionException $e) {
            if ($e->reintentable && $this->attempts() < $this->tries) {
                $svc->marcarError($carga, $e->getMessage() . ' (intento ' . $this->attempts() . ' de ' . $this->tries . ')', false);
                $this->release($this->backoff()[min($this->attempts() - 1, 1)]);

                return;
            }
            $svc->marcarError($carga, $e->getMessage());
        }
    }

    public function failed(Throwable $e): void
    {
        $carga = FacturaCarga::find($this->cargaId);
        if ($carga && !in_array($carga->estado, [FacturaCarga::APROBADA, FacturaCarga::RECHAZADA], true)) {
            app(FacturaCargaService::class)->marcarError($carga, 'Fallo inesperado: ' . mb_substr($e->getMessage(), 0, 400));
        }
    }
}
