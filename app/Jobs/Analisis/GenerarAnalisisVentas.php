<?php

namespace App\Jobs\Analisis;

use App\Models\AnalisisVenta;
use App\Services\Analisis\VentasAnalizador;
use App\Services\Analisis\VentasDatos;
use App\Services\Facturas\TranscripcionException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/** Arma los datos con los filtros del usuario, los envía a Claude y guarda la conclusión. */
class GenerarAnalisisVentas implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 300;

    public function __construct(public int $analisisId)
    {
    }

    public function handle(): void
    {
        $a = AnalisisVenta::find($this->analisisId);
        if (!$a || $a->estado === 'listo') {
            return;
        }

        try {
            $a->update(['estado' => 'generando', 'error' => null]);

            $f = VentasDatos::filtros((array) $a->filtros);
            $d = VentasDatos::construir($f);
            if (($d['resumen']['totales']['pedidos'] ?? 0) === 0) {
                $a->update(['estado' => 'error', 'error' => 'No hay ventas con los filtros elegidos. Amplía el período o quita filtros.']);

                return;
            }
            $a->update(['datos' => json_encode($d['resumen'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);

            VentasAnalizador::analizar($a->refresh());
        } catch (TranscripcionException $e) {
            if ($e->reintentable && $this->attempts() < $this->tries) {
                $a->update(['estado' => 'en_cola', 'error' => $e->getMessage() . ' (intento ' . $this->attempts() . ' de ' . $this->tries . ')']);
                $this->release(30 * $this->attempts());

                return;
            }
            $a->update(['estado' => 'error', 'error' => mb_substr($e->getMessage(), 0, 500)]);
        } catch (Throwable $e) {
            $a->update(['estado' => 'error', 'error' => mb_substr('Error inesperado: ' . $e->getMessage(), 0, 500)]);
            report($e);
        }
    }
}
