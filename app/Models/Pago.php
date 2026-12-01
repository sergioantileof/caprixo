<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(["medio_pago", "monto", "tarjeta", "fecha_autorizacion", "fecha_transaccion", "codigo_autorizacion", "tipo_pago", "codigo_respuesta", "pedido_id", "user_id", "estado_id", "created_at", "updated_at", "token", "caja_id"])]
class Pago extends Model
{
    public function pedido(): HasOne
    {
        return $this->hasOne(PedidoEncabezado::class, 'id', 'pedido_id');
    }
    
    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
    
    public function estado(): HasOne
    {
        return $this->hasOne(Estado::class, 'id', 'estado_id');
    }

}
