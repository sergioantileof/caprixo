<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['codigo', 'email', 'fecha_expiracion', 'proceso', 'estado_id', 'created_at', 'created_at'])]
class OtpCodigo extends Model
{
    //
}
