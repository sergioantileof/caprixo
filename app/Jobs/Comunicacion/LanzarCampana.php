<?php

namespace App\Jobs\Comunicacion;

use App\Models\ComunicacionCampana;
use App\Services\Comunicaciones\ComunicacionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Convierte la audiencia de una campaña en envíos individuales, escalonados para respetar el ritmo del proveedor. */
class LanzarCampana implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 600;

    public function __construct(public int $campanaId)
    {
    }

    public function handle(ComunicacionService $svc): void
    {
        $c = ComunicacionCampana::with('plantilla')->find($this->campanaId);
        if (!$c || $c->estado !== 'procesando') {
            return;
        }

        $pl = $c->plantilla;
        $porSegundo = max(1, (int) config('comunicaciones.' . ($pl->canal === 'email' ? 'email' : 'whatsapp') . '.por_segundo'));
        $i = 0;

        // Clientes ya incluidos (si el job se relanza no se duplica a nadie)
        $ya = $c->envios()->pluck('user_id')->flip();

        $svc->audiencia($c->filtros ?? [], $pl->canal, (bool) $pl->marketing)
            ->orderBy('users.id')
            ->chunkById(200, function ($usuarios) use ($svc, $c, $pl, $porSegundo, &$i, $ya) {
                foreach ($usuarios as $u) {
                    if ($ya->has($u->id)) {
                        continue;
                    }
                    $envio = $svc->crearEnvio($u, $pl, $c->variables_extra ?? [], 'masivo', $c->id, $c->user_id);
                    if ($envio->estado === 'en_cola') {
                        EnviarComunicacion::dispatch($envio->id)->delay(now()->addSeconds(intdiv($i, $porSegundo)));
                        $i++;
                    }
                }
            }, 'users.id', 'id');

        $c->update(['estado' => 'lanzada', 'total' => $c->envios()->count(), 'lanzada_at' => now()]);
    }

    public function failed(\Throwable $e): void
    {
        ComunicacionCampana::where('id', $this->campanaId)->update(['estado' => 'cancelada']);
    }
}
