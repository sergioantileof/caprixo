<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['titulo', 'imagen', 'subproducto_id', 'created_at', 'updated_at'])]
class SubproductosImagen extends Model
{
    protected $table = 'subproductos_imagenes';
}
