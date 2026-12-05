<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'titulo', 'estado', 'filtros', 'datos', 'conclusion', 'modelo', 'tokens_entrada', 'tokens_salida', 'duracion_ms', 'error'])]
class AnalisisVenta extends Model
{
    protected $table = 'analisis_ventas';

    public const ESTADOS = [
        'en_cola'   => 'En cola',
        'generando' => 'Analizando',
        'listo'     => 'Listo',
        'error'     => 'Con error',
    ];

    protected function casts(): array
    {
        return ['filtros' => 'array'];
    }

    public function enCurso(): bool
    {
        return in_array($this->estado, ['en_cola', 'generando'], true);
    }

    /** Datos enviados a Claude, como arreglo. */
    public function datosArray(): array
    {
        return json_decode((string) $this->datos, true) ?: [];
    }
}
