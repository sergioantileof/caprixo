<?php

namespace App\Services\Comunicaciones;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Envío de email transaccional por la API REST de Brevo (POST /smtp/email). */
class BrevoMailService
{
    /** @return string messageId de Brevo (sin < >), con el que llegan después los webhooks */
    public function enviar(string $email, ?string $nombre, string $asunto, string $html, array $tags = []): string
    {
        $key = config('comunicaciones.brevo.api_key');
        if (!$key) {
            throw new RuntimeException('Falta BREVO_API_KEY en el .env');
        }

        $payload = [
            'sender'      => [
                'name'  => config('comunicaciones.email.remitente_nombre'),
                'email' => config('comunicaciones.email.remitente_email'),
            ],
            'to'          => [array_filter(['email' => $email, 'name' => $nombre])],
            'subject'     => $asunto,
            'htmlContent' => $html,
        ];
        if ($tags) {
            $payload['tags'] = array_values($tags);
        }

        $resp = Http::withHeaders(['api-key' => $key, 'accept' => 'application/json'])
            ->timeout(20)
            ->post(rtrim(config('comunicaciones.brevo.url'), '/') . '/smtp/email', $payload);

        if (!$resp->successful()) {
            throw new RuntimeException('Brevo ' . $resp->status() . ': ' . ($resp->json('message') ?? $resp->body()));
        }

        $id = BrevoWebhook::limpiarId($resp->json('messageId'));
        if (!$id) {
            throw new RuntimeException('Brevo no devolvió messageId');
        }

        return $id;
    }
}
