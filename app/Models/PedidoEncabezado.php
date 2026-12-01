<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(["tipo_entrega",	"medio_pago", "cantidad", "subtotal", "descuento", "total", "codigo_descuento", "user_id", "estado_id", "created_at", "updated_at", "cliente_id", "caja_id"])]
class PedidoEncabezado extends Model
{

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
    
    public function cliente(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'cliente_id');
    }

    public function caja(): HasOne
    {
        return $this->hasOne(Caja::class, 'id', 'caja_id');
    }

    public function estado(): HasOne
    {
        return $this->hasOne(Estado::class, 'id', 'estado_id');
    }	

    public function pedidoProductos(): HasMany
    {
        return $this->hasMany(PedidoProducto::class, 'pedido_id', 'id');
    }   
}
