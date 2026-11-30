<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id', 'campana_id', 'plantilla_id', 'canal', 'tipo', 'destino', 'asunto', 'contenido', 'estado',
    'proveedor_id', 'error', 'enviado_at', 'entregado_at', 'leido_at', 'clic_at', 'clics', 'enviado_por',
])]
class ComunicacionEnvio extends Model
{
    protected $table = 'comunicacion_envios';

    protected function casts(): array
    {
        return [
            'enviado_at'   => 'datetime',
            'entregado_at' => 'datetime',
            'leido_at'     => 'datetime',
            'clic_at'      => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function campana(): BelongsTo
    {
        return $this->belongsTo(ComunicacionCampana::class, 'campana_id');
    }

    public function plantilla(): BelongsTo
    {
        return $this->belongsTo(ComunicacionPlantilla::class, 'plantilla_id');
    }

    public function remitente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enviado_por');
    }
}
