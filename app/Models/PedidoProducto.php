<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(["cantidad", "subtotal", "descuento", "total", "codigo_descuento", "subproducto_id", "pedido_id", "user_id", "estado_id", "created_at", "updated_at"])]
class PedidoProducto extends Model
{

    public function subproducto(): HasOne
    {
        return $this->hasOne(Subproducto::class, 'id', 'subproducto_id');
    }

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
