<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(["precio_unitario", "precio_unitario_neto", "margen_porcentaje", "precio_venta", "cantidad", "total", "subproducto_id", "materia_prima_id", "compra_id", "user_id", "estado_id", "created_at", "updated_at", "iva", "neto",
    "descripcion", "codigo_proveedor", "unidad", "descuento"])]
class ComprasProducto extends Model
{
    protected function casts(): array
    {
        return ['cantidad' => 'float', 'precio_unitario_neto' => 'float'];
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(ComprasEncabezado::class, 'compra_id');
    }

    public function subproducto(): BelongsTo
    {
        return $this->belongsTo(Subproducto::class, 'subproducto_id');
    }

    public function materiaPrima(): BelongsTo
    {
        return $this->belongsTo(MateriaPrima::class, 'materia_prima_id');
    }

    /** Nombre del ítem comprado, sea subproducto o materia prima. */
    public function nombreItem(): string
    {
        if ($this->materia_prima_id) {
            return (string) ($this->materiaPrima?->titulo ?? 'Materia prima #' . $this->materia_prima_id);
        }

        $s = $this->subproducto;

        return $s ? trim(($s->producto?->titulo ?? '') . ' ' . $s->subtitulo) : 'Subproducto #' . $this->subproducto_id;
    }
}
