<?php

namespace App\Models;

use App\Services\RutService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

#[Fillable(["rut", "dv", "titulo", "activo", "created_at", "updated_at"])]
class Proveedor extends Model
{
    protected $table = 'proveedores';

    protected function casts(): array
    {
        return [
            'rut'    => 'integer',
            'activo' => 'boolean',
        ];
    }

    /** RUT con puntos y guion: 12.345.678-5 */
    protected function rutFormateado(): Attribute
    {
        return Attribute::get(fn () => RutService::formatear($this->rut, $this->dv));
    }
}
