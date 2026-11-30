<?php

namespace App\Services\Comunicaciones;

/** Estados de un envío y cómo evolucionan según los eventos de Brevo y Meta. */
final class Estados
{
    public const ETIQUETAS = [
        'en_cola'   => 'En cola',
        'enviado'   => 'Enviado',
        'entregado' => 'Entregado',
        'leido'     => 'Leído',
        'fallido'   => 'Fallido',
        'rebotado'  => 'Rebotado',
        'cancelado' => 'Cancelado',
    ];

    private const AVANCE = ['en_cola' => 0, 'enviado' => 1, 'entregado' => 2, 'leido' => 3];
    private const FALLOS = ['fallido', 'rebotado'];

    /**
     * Estado resultante al recibir un evento, o null si no cambia nada.
     * Los estados solo avanzan (un "enviado" tardío no baja un "leído") y
     * un fallo no pisa un mensaje ya entregado o leído.
     */
    public static function transicion(string $actual, string $nuevo): ?string
    {
        if ($actual === 'cancelado' || $actual === $nuevo) {
            return null;
        }

        if (in_array($nuevo, self::FALLOS, true)) {
            return in_array($actual, ['entregado', 'leido'], true) ? null : $nuevo;
        }

        if (!isset(self::AVANCE[$nuevo])) {
            return null;
        }
        if (in_array($actual, self::FALLOS, true)) {
            return $nuevo;
        }

        return self::AVANCE[$nuevo] > (self::AVANCE[$actual] ?? 0) ? $nuevo : null;
    }

    /**
     * Evento de Brevo → ['estado' => ..., 'clic' => bool, 'baja' => bool] o null si solo se registra.
     */
    public static function desdeBrevo(string $evento): ?array
    {
        return match (strtolower($evento)) {
            'request', 'sent'                                    => ['estado' => 'enviado'],
            'delivered'                                          => ['estado' => 'entregado'],
            'opened', 'unique_opened', 'proxy_open',
            'unique_proxy_open', 'loadedbyproxy'                 => ['estado' => 'leido'],
            'click'                                              => ['estado' => 'leido', 'clic' => true],
            'soft_bounce', 'blocked', 'error'                    => ['estado' => 'fallido'],
            'hard_bounce', 'invalid_email'                       => ['estado' => 'rebotado', 'baja' => true],
            'spam', 'complaint'                                  => ['estado' => 'rebotado', 'baja' => true],
            'unsubscribed'                                       => ['baja' => true],
            default                                              => null, // deferred y otros: solo bitácora
        };
    }

    /** Estado de WhatsApp (sent, delivered, read, failed) → estado interno. */
    public static function desdeWhatsapp(string $estado): ?string
    {
        return match (strtolower($estado)) {
            'sent'      => 'enviado',
            'delivered' => 'entregado',
            'read'      => 'leido',
            'failed'    => 'fallido',
            default     => null,
        };
    }
}
