<?php

namespace App\Http\Controllers;

use App\Services\Comunicaciones\ComunicacionService;
use App\Services\Comunicaciones\WhatsappWebhook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsappWebhookController extends Controller
{
    /** GET: verificación que hace Meta al registrar el webhook. */
    public function verificar(Request $r)
    {
        $modo = $r->query('hub_mode', $r->query('hub.mode'));
        $token = (string) $r->query('hub_verify_token', $r->query('hub.verify_token'));
        $reto = $r->query('hub_challenge', $r->query('hub.challenge'));
        $esperado = (string) config('comunicaciones.whatsapp.verify_token');

        if ($modo === 'subscribe' && $esperado !== '' && hash_equals($esperado, $token)) {
            return response((string) $reto, 200)->header('Content-Type', 'text/plain');
        }

        return response('Token de verificación inválido', 403);
    }

    /** POST: estados de entrega y mensajes entrantes. */
    public function recibir(Request $r, ComunicacionService $svc)
    {
        $crudo = $r->getContent();

        if (!WhatsappWebhook::firmaValida($crudo, $r->header('X-Hub-Signature-256'), config('comunicaciones.whatsapp.app_secret'))) {
            Log::warning('Webhook WhatsApp con firma inválida', ['ip' => $r->ip()]);

            return response('Firma inválida', 403);
        }

        $json = json_decode($crudo, true);
        if (!is_array($json)) {
            return response('JSON inválido', 400);
        }

        // Si algo falla se responde 500 y Meta reintenta; el procesamiento es idempotente (wamid único)
        $svc->procesarWhatsapp(WhatsappWebhook::parsear($json, config('comunicaciones.whatsapp.phone_number_id')));

        return response('EVENT_RECEIVED', 200);
    }
}
