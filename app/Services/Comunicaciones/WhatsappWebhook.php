<?php

namespace App\Services\Comunicaciones;

use Carbon\Carbon;

/** Interpreta los webhooks de la WhatsApp Cloud API (Meta). */
final class WhatsappWebhook
{
    /** Firma X-Hub-Signature-256 = "sha256=" + HMAC-SHA256 del cuerpo crudo con el App Secret. */
    public static function firmaValida(string $cuerpoCrudo, ?string $cabecera, ?string $secreto): bool
    {
        if ($secreto === null || $secreto === '' || $cabecera === null || !str_starts_with($cabecera, 'sha256=')) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $cuerpoCrudo, $secreto), substr($cabecera, 7));
    }

    /**
     * @return array{estados: array, mensajes: array}
     *   estados:  [wamid, estado, fecha, telefono, error]
     *   mensajes: [wamid, telefono, nombre, tipo, texto, media_id, fecha]
     */
    public static function parsear(array $payload, ?string $phoneNumberId = null): array
    {
        $estados = [];
        $mensajes = [];

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $v = $change['value'] ?? [];
                if (($change['field'] ?? 'messages') !== 'messages') {
                    continue;
                }
                // Ignora eventos de otro número de la misma cuenta
                if ($phoneNumberId && !empty($v['metadata']['phone_number_id']) && (string) $v['metadata']['phone_number_id'] !== (string) $phoneNumberId) {
                    continue;
                }

                $nombres = [];
                foreach ($v['contacts'] ?? [] as $c) {
                    $nombres[$c['wa_id'] ?? ''] = $c['profile']['name'] ?? null;
                }

                foreach ($v['statuses'] ?? [] as $s) {
                    $err = $s['errors'][0] ?? null;
                    $estados[] = [
                        'wamid'    => $s['id'] ?? null,
                        'estado'   => (string) ($s['status'] ?? ''),
                        'fecha'    => self::fecha($s['timestamp'] ?? null),
                        'telefono' => $s['recipient_id'] ?? null,
                        'error'    => $err ? trim(($err['code'] ?? '') . ' ' . ($err['title'] ?? '') . ' ' . ($err['error_data']['details'] ?? $err['message'] ?? '')) : null,
                    ];
                }

                foreach ($v['messages'] ?? [] as $m) {
                    $tipo = (string) ($m['type'] ?? 'text');
                    $texto = null;
                    $media = null;

                    switch ($tipo) {
                        case 'text':
                            $texto = $m['text']['body'] ?? null;
                            break;
                        case 'image': case 'video': case 'audio': case 'sticker': case 'document':
                            $media = $m[$tipo]['id'] ?? null;
                            $texto = $m[$tipo]['caption'] ?? ($m[$tipo]['filename'] ?? null);
                            break;
                        case 'location':
                            $texto = trim(($m['location']['name'] ?? '') . ' https://maps.google.com/?q=' . ($m['location']['latitude'] ?? '') . ',' . ($m['location']['longitude'] ?? ''));
                            break;
                        case 'button':
                            $texto = $m['button']['text'] ?? null;
                            break;
                        case 'interactive':
                            $texto = $m['interactive']['button_reply']['title'] ?? $m['interactive']['list_reply']['title'] ?? null;
                            break;
                        case 'reaction':
                            $texto = $m['reaction']['emoji'] ?? null;
                            break;
                    }

                    $mensajes[] = [
                        'wamid'    => $m['id'] ?? null,
                        'telefono' => $m['from'] ?? null,
                        'nombre'   => $nombres[$m['from'] ?? ''] ?? null,
                        'tipo'     => $tipo,
                        'texto'    => $texto,
                        'media_id' => $media,
                        'fecha'    => self::fecha($m['timestamp'] ?? null),
                    ];
                }
            }
        }

        return ['estados' => $estados, 'mensajes' => $mensajes];
    }

    private static function fecha(mixed $ts): Carbon
    {
        return is_numeric($ts) ? Carbon::createFromTimestamp((int) $ts) : Carbon::now();
    }
}
