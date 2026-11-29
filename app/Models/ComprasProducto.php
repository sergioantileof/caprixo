<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(["precio_unitario", "precio_unitario_neto", "margen_porcentaje", "precio_venta", "cantidad", "total", "subproducto_id", "compra_id", "user_id", "estado_id", "created_at", "updated_at", "iva", "neto"])]
class ComprasProducto extends Model
{

}