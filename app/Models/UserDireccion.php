<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

#[Fillable(['alias', 'calle', 'numero', 'tipo_vivienda', 'ciudad', 'comuna', 'region', 'indicacion', 'predeterminado', 'user_id', 'estado_id', 'created_at', 'created_at'])]
class UserDireccion extends Model
{

    protected $table = 'user_direcciones';

    protected function calle(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => ucwords($value),
            set: fn (string $value) => strtolower($value),
        );
    }

    protected function ciudad(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => ucwords($value),
            set: fn (string $value) => strtolower($value),
        );
    }
    
    protected function region(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => ucwords($value),
            set: fn (string $value) => strtolower($value),
        );
    }

}
