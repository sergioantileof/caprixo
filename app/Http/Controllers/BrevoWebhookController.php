<?php

namespace App\Http\Controllers;

use App\Services\Comunicaciones\BrevoWebhook;
use App\Services\Comunicaciones\ComunicacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BrevoWebhookController extends Controller
{
    /** POST /webhooks/brevo?token=... — Brevo no firma sus webhooks, por eso el token va en la URL. */
    public function recibir(Request $r, ComunicacionService $svc)
    {
        if (!BrevoWebhook::tokenValido($r->query('token'), config('comunicaciones.brevo.webhook_token'))) {
            Log::warning('Webhook Brevo con token inválido', ['ip' => $r->ip()]);

            return response('No autorizado', 401);
        }

        $json = json_decode($r->getContent(), true);
        if (!is_array($json)) {
            return response('JSON inválido', 400);
        }

        $svc->procesarBrevo(BrevoWebhook::parsear($json));

        return response()->json(['ok' => true]);
    }
}
