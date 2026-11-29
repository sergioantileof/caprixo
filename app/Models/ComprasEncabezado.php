<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(["medio_pago", "fecha", "tipo_documento", "numero_documento", "total", "cantidad", "user_id", "estado_id", "created_at", "updated_at", "proveedor_id", "iva", "neto"])] 
class ComprasEncabezado extends Model
{

    public function estado(): HasOne
    {
        return $this->hasOne(Estado::class, 'id', 'estado_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    public function proveedor(): HasOne
    {
        return $this->hasOne(Proveedor::class, 'id', 'proveedor_id');
    }    

}
