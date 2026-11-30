<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id', 'email_ok', 'wsp_ok', 'email_ok_at', 'wsp_ok_at', 'origen',
    'baja_email_at', 'baja_wsp_at', 'motivo_baja',
])]
class ComunicacionPreferencia extends Model
{
    protected $table = 'comunicacion_preferencias';

    protected function casts(): array
    {
        return [
            'email_ok'      => 'boolean',
            'wsp_ok'        => 'boolean',
            'email_ok_at'   => 'datetime',
            'wsp_ok_at'     => 'datetime',
            'baja_email_at' => 'datetime',
            'baja_wsp_at'   => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
