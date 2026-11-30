<?php

namespace App\Services\Comunicaciones;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Cliente mínimo de la WhatsApp Cloud API (Meta Graph API). */
class WhatsappCloudService
{
    private function http(): PendingRequest
    {
        $token = config('comunicaciones.whatsapp.token');
        if (!$token) {
            throw new RuntimeException('Falta WHATSAPP_TOKEN en el .env');
        }

        return Http::withToken($token)->acceptJson()->timeout(20);
    }

    private function base(): string
    {
        return 'https://graph.facebook.com/' . config('comunicaciones.whatsapp.version');
    }

    private function mensajesUrl(): string
    {
        $id = config('comunicaciones.whatsapp.phone_number_id');
        if (!$id) {
            throw new RuntimeException('Falta WHATSAPP_PHONE_NUMBER_ID en el .env');
        }

        return $this->base() . "/{$id}/messages";
    }

    private function enviarPayload(array $payload): string
    {
        $resp = $this->http()->post($this->mensajesUrl(), ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual'] + $payload);

        if (!$resp->successful()) {
            $e = $resp->json('error') ?? [];
            throw new RuntimeException('WhatsApp ' . ($e['code'] ?? $resp->status()) . ': ' . ($e['error_data']['details'] ?? $e['message'] ?? $resp->body()));
        }

        $wamid = $resp->json('messages.0.id');
        if (!$wamid) {
            throw new RuntimeException('WhatsApp no devolvió el id del mensaje');
        }

        return $wamid;
    }

    /** Plantilla aprobada (permitida fuera de la ventana de 24 h). @param string[] $parametros valores de {{1}}, {{2}}... */
    public function enviarPlantilla(string $telefono, string $nombrePlantilla, string $idioma, array $parametros): string
    {
        $template = ['name' => $nombrePlantilla, 'language' => ['code' => $idioma]];
        if ($parametros) {
            $template['components'] = [[
                'type'       => 'body',
                'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => (string) $p], array_values($parametros)),
            ]];
        }

        return $this->enviarPayload(['to' => $telefono, 'type' => 'template', 'template' => $template]);
    }

    /** Texto libre: solo dentro de las 24 h posteriores al último mensaje del cliente. */
    public function enviarTexto(string $telefono, string $texto): string
    {
        return $this->enviarPayload(['to' => $telefono, 'type' => 'text', 'text' => ['body' => $texto, 'preview_url' => true]]);
    }

    /** Marca como leído (doble check azul) un mensaje entrante. */
    public function marcarLeido(string $wamid): void
    {
        $this->http()->post($this->mensajesUrl(), ['messaging_product' => 'whatsapp', 'status' => 'read', 'message_id' => $wamid]);
    }

    /** @return array{0: string, 1: string} [binario, mime] de un archivo recibido */
    public function descargarMedia(string $mediaId): array
    {
        $meta = $this->http()->get($this->base() . '/' . $mediaId);
        if (!$meta->successful() || !$meta->json('url')) {
            throw new RuntimeException('No se pudo obtener el archivo de WhatsApp');
        }
        $bin = $this->http()->get($meta->json('url'));
        if (!$bin->successful()) {
            throw new RuntimeException('No se pudo descargar el archivo de WhatsApp');
        }

        return [$bin->body(), $meta->json('mime_type') ?? 'application/octet-stream'];
    }

    /** Plantillas creadas en Meta (nombre, idioma, estado APPROVED/PENDING/REJECTED...). */
    public function listarPlantillas(): array
    {
        $waba = config('comunicaciones.whatsapp.waba_id');
        if (!$waba) {
            throw new RuntimeException('Falta WHATSAPP_WABA_ID en el .env');
        }

        $out = [];
        $url = $this->base() . "/{$waba}/message_templates";
        $query = ['limit' => 100, 'fields' => 'name,language,status,category'];
        do {
            $resp = $this->http()->get($url, $query);
            if (!$resp->successful()) {
                throw new RuntimeException('WhatsApp ' . $resp->status() . ': ' . ($resp->json('error.message') ?? $resp->body()));
            }
            $out = array_merge($out, $resp->json('data') ?? []);
            $url = $resp->json('paging.next');
            $query = [];
        } while ($url);

        return $out;
    }
}
