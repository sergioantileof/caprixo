<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(["medio_pago", "fecha", "tipo_documento", "numero_documento", "total", "cantidad", "user_id", "estado_id", "created_at", "updated_at", "proveedor_id", "iva", "neto",
    "factura_carga_id", "archivo_path", "exento", "otros_impuestos", "descuento"])]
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

    public function productos(): HasMany
    {
        return $this->hasMany(ComprasProducto::class, 'compra_id');
    }

    /** Pre-carga (imagen y transcripción) de la que salió esta compra, si existe. */
    public function carga(): BelongsTo
    {
        return $this->belongsTo(FacturaCarga::class, 'factura_carga_id');
    }
}
