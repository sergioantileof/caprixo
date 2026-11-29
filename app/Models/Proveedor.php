<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(["titulo", "created_at", "updated_at"])]
class Proveedor extends Model
{
    protected $table = 'proveedores';
    
}
