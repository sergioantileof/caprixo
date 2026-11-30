<?php

namespace App\Jobs\Comunicacion;

use App\Models\ComunicacionEnvio;
use App\Models\WspMensaje;
use App\Services\Comunicaciones\BrevoMailService;
use App\Services\Comunicaciones\ComunicacionService;
use App\Services\Comunicaciones\Texto;
use App\Services\Comunicaciones\WhatsappCloudService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Envía un registro de comunicacion_envios (email por Brevo o plantilla de WhatsApp). */
class EnviarComunicacion implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public array $backoff = [30, 120];

    public function __construct(public int $envioId)
    {
    }

    public function handle(ComunicacionService $svc): void
    {
        $envio = ComunicacionEnvio::with(['plantilla', 'usuario'])->find($this->envioId);

        // Solo se envía lo que sigue en cola (evita duplicados si el job se reintenta tras un éxito)
        if (!$envio || $envio->estado !== 'en_cola' || $envio->proveedor_id) {
            return;
        }

        try {
            if ($envio->canal === 'email') {
                $id = app(BrevoMailService::class)->enviar(
                    $envio->destino,
                    $envio->usuario ? $svc->variablesUsuario($envio->usuario)['nombre_completo'] : null,
                    (string) $envio->asunto,
                    $envio->contenido,
                    array_filter(['envio-' . $envio->id, $envio->campana_id ? 'campana-' . $envio->campana_id : null]),
                );
            } else {
                $pl = $envio->plantilla;
                $vars = $envio->usuario ? $svc->variablesUsuario($envio->usuario, $envio->campana?->variables_extra ?? []) : [];
                $params = Texto::parametrosWsp($pl->variables ?? [], $vars);
                $id = app(WhatsappCloudService::class)->enviarPlantilla(
                    $envio->destino,
                    $pl->wsp_nombre,
                    $pl->wsp_idioma ?: config('comunicaciones.whatsapp.idioma'),
                    $params,
                );
            }
        } catch (\Throwable $e) {
            if ($this->attempts() >= $this->tries) {
                $envio->update(['estado' => 'fallido', 'error' => mb_substr($e->getMessage(), 0, 500)]);

                return;
            }
            throw $e; // reintento con backoff
        }

        $envio->update(['estado' => 'enviado', 'proveedor_id' => $id, 'enviado_at' => now(), 'error' => null]);

        if ($envio->canal === 'whatsapp') {
            $conv = $svc->conversacionPara($envio->destino);
            WspMensaje::create([
                'conversacion_id' => $conv->id,
                'direccion'       => 'saliente',
                'tipo'            => 'template',
                'contenido'       => $envio->contenido,
                'wamid'           => $id,
                'estado'          => 'enviado',
                'envio_id'        => $envio->id,
                'user_id'         => $envio->enviado_por,
                'enviado_at'      => now(),
            ]);
            $conv->update(['ultimo_mensaje_at' => now()]);
        }
    }
}
