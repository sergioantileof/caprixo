<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['canal', 'evento', 'proveedor_id', 'envio_id', 'payload', 'procesado'])]
class ComunicacionEvento extends Model
{
    protected $table = 'comunicacion_eventos';

    protected function casts(): array
    {
        return ['payload' => 'array', 'procesado' => 'boolean'];
    }
}
