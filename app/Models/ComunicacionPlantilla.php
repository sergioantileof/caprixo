<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'canal', 'codigo', 'nombre', 'asunto', 'contenido', 'variables', 'wsp_nombre', 'wsp_idioma',
    'wsp_categoria', 'wsp_estado', 'marketing', 'activo', 'user_id',
])]
class ComunicacionPlantilla extends Model
{
    protected $table = 'comunicacion_plantillas';

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'marketing' => 'boolean',
            'activo'    => 'boolean',
        ];
    }

    public function envios(): HasMany
    {
        return $this->hasMany(ComunicacionEnvio::class, 'plantilla_id');
    }
}
