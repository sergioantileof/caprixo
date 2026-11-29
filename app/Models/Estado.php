<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Estado extends Model
{

    public function pedidoEncabezado(): BelongsTo
    {
        return $this->belongsTo(PedidoEncabezado::class, 'estado_id', 'id');
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class, 'estado_id', 'id');
    }    

}
