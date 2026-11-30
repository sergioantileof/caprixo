<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'telefono', 'nombre_contacto', 'ultimo_mensaje_at', 'ultimo_entrante_at', 'no_leidos', 'estado', 'asignado_a'])]
class WspConversacion extends Model
{
    protected $table = 'wsp_conversaciones';

    protected function casts(): array
    {
        return [
            'ultimo_mensaje_at'  => 'datetime',
            'ultimo_entrante_at' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function mensajes(): HasMany
    {
        return $this->hasMany(WspMensaje::class, 'conversacion_id');
    }

    /** WhatsApp solo permite texto libre dentro de las 24 h posteriores al último mensaje del cliente. */
    public function ventanaAbierta(): bool
    {
        return $this->ultimo_entrante_at !== null && $this->ultimo_entrante_at->gt(now()->subHours(24));
    }

    public function nombreMostrar(): string
    {
        if ($this->usuario) {
            return trim(ucwords($this->usuario->name . ' ' . $this->usuario->lastname));
        }

        return $this->nombre_contacto ?: '+' . $this->telefono;
    }
}
