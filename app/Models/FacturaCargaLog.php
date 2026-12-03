<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['carga_id', 'nivel', 'evento', 'mensaje', 'contexto', 'user_id'])]
class FacturaCargaLog extends Model
{
    protected $table = 'factura_carga_logs';
    public $timestamps = false;

    protected function casts(): array
    {
        return ['contexto' => 'array', 'created_at' => 'datetime'];
    }
}
