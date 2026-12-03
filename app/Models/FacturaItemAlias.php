<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['proveedor_rut', 'descripcion_norm', 'destino', 'item_id'])]
class FacturaItemAlias extends Model
{
    protected $table = 'factura_item_alias';
}
