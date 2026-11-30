<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'conversacion_id', 'direccion', 'tipo', 'contenido', 'wamid', 'media_id', 'estado', 'error',
    'envio_id', 'user_id', 'enviado_at', 'entregado_at', 'leido_at',
])]
class WspMensaje extends Model
{
    protected $table = 'wsp_mensajes';

    protected function casts(): array
    {
        return [
            'enviado_at'   => 'datetime',
            'entregado_at' => 'datetime',
            'leido_at'     => 'datetime',
        ];
    }

    public function conversacion(): BelongsTo
    {
        return $this->belongsTo(WspConversacion::class, 'conversacion_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
