<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'carga_id', 'linea', 'codigo', 'descripcion', 'cantidad', 'unidad', 'precio_unitario_neto', 'descuento', 'neto', 'iva', 'total',
    'destino', 'item_id', 'sugerido_id', 'sugerido_tipo', 'sugerido_score', 'nueva_empresa', 'nueva_formato',
    'nueva_titulo', 'nueva_reventa', 'nueva_categoria', 'nueva_producto', 'nueva_subcategoria_id', 'nueva_precio_venta', 'nueva_codigo_barra',
])]
class FacturaCargaItem extends Model
{
    protected $table = 'factura_carga_items';

    public const DESTINOS = [
        'subproducto'         => 'Subproducto (producto de venta)',
        'materia_prima'       => 'Materia prima / insumo',
        'nueva_materia_prima' => 'Crear materia prima nueva (opcional: con subproducto de reventa)',
        'omitir'              => 'No registrar esta línea',
    ];

    protected function casts(): array
    {
        return [
            'cantidad'             => 'float',
            'precio_unitario_neto' => 'float',
            'nueva_reventa'        => 'boolean',
        ];
    }

    public function carga(): BelongsTo
    {
        return $this->belongsTo(FacturaCarga::class, 'carga_id');
    }
}
