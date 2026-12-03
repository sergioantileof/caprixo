<?php

namespace App\Services\Facturas;

use RuntimeException;

/** Fallo al transcribir. `reintentable` = vale la pena volver a intentar (red, saturación) o no (clave, imagen inválida). */
class TranscripcionException extends RuntimeException
{
    public function __construct(string $mensaje, public readonly bool $reintentable = false, public readonly ?int $estadoHttp = null)
    {
        parent::__construct($mensaje);
    }
}
