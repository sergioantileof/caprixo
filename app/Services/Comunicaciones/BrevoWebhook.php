<?php

namespace App\Services\Comunicaciones;

use Carbon\Carbon;

/** Interpreta los webhooks transaccionales de Brevo. */
final class BrevoWebhook
{
    /** El token va en la URL (?token=...) porque Brevo no firma sus webhooks. */
    public static function tokenValido(?string $recibido, ?string $esperado): bool
    {
        return $esperado !== null && $esperado !== '' && $recibido !== null && hash_equals($esperado, $recibido);
    }

    /** "<202611...@smtp-relay.mailin.fr>" → "202611...@smtp-relay.mailin.fr" */
    public static function limpiarId(?string $id): ?string
    {
        $id = trim((string) $id);

        return $id === '' ? null : trim($id, '<>');
    }

    /**
     * @return array<int, array{evento: string, message_id: ?string, email: ?string, fecha: Carbon, tags: array, motivo: ?string}>
     */
    public static function parsear(array $json): array
    {
        $lista = match (true) {
            isset($json['event'])                                  => [$json],
            isset($json['events']) && is_array($json['events'])    => $json['events'],
            array_is_list($json) && $json !== []                   => $json,
            default                                                => [],
        };

        $eventos = [];
        foreach ($lista as $e) {
            if (!is_array($e) || empty($e['event'])) {
                continue;
            }
            $tags = $e['tags'] ?? (isset($e['tag']) && $e['tag'] !== '' ? [$e['tag']] : []);
            $eventos[] = [
                'evento'     => strtolower((string) $e['event']),
                'message_id' => self::limpiarId($e['message-id'] ?? $e['messageId'] ?? null),
                'email'      => $e['email'] ?? null,
                'fecha'      => self::fecha($e),
                'tags'       => is_array($tags) ? $tags : [$tags],
                'motivo'     => $e['reason'] ?? null,
            ];
        }

        return $eventos;
    }

    private static function fecha(array $e): Carbon
    {
        try {
            if (!empty($e['ts_epoch'])) {
                return Carbon::createFromTimestamp((int) floor($e['ts_epoch'] / 1000));
            }
            if (!empty($e['ts_event'])) {
                return Carbon::createFromTimestamp((int) $e['ts_event']);
            }
            if (!empty($e['date'])) {
                return Carbon::parse($e['date']);
            }
        } catch (\Throwable $ex) {
            // se usa la hora actual
        }

        return Carbon::now();
    }
}
