<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'canal', 'plantilla_id', 'filtros', 'variables_extra', 'estado', 'total', 'user_id', 'lanzada_at'])]
class ComunicacionCampana extends Model
{
    protected $table = 'comunicacion_campanas';

    protected function casts(): array
    {
        return [
            'filtros'         => 'array',
            'variables_extra' => 'array',
            'lanzada_at'      => 'datetime',
        ];
    }

    public function plantilla(): BelongsTo
    {
        return $this->belongsTo(ComunicacionPlantilla::class, 'plantilla_id');
    }

    public function envios(): HasMany
    {
        return $this->hasMany(ComunicacionEnvio::class, 'campana_id');
    }
}
