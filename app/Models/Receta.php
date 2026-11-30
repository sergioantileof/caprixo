<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'titulo', 'categoria', 'descripcion', 'rendimiento', 'unidad_rendimiento',
    'tiempo_preparacion', 'tiempo_coccion',
    'margen_porcentaje', 'comision_porcentaje', 'costos_fijos',
    'costo_ingredientes', 'costo_total', 'margen_monto', 'comision_monto', 'utilidad',
    'precio_neto', 'iva', 'precio_venta',
    'costo_unidad', 'precio_neto_unidad', 'precio_venta_unidad',
    'user_id', 'estado_id',
])]
class Receta extends Model
{
    public const CATEGORIAS = [
        'pastelería' => 'Pastelería',
        'empanadas'  => 'Empanadas',
        'panes'      => 'Panes',
    ];

    public const ESTADOS = [
        1 => 'Activo',
        2 => 'Inactivo',
    ];

    public const UNIDADES_RENDIMIENTO = ['unidades', 'porciones', 'kilos'];

    protected function casts(): array
    {
        return [
            'margen_porcentaje'   => 'float',
            'comision_porcentaje' => 'float',
        ];
    }

    public function ingredientes(): HasMany
    {
        return $this->hasMany(RecetaIngrediente::class)->orderBy('orden');
    }

    public function pasos(): HasMany
    {
        return $this->hasMany(RecetaPaso::class)->orderBy('orden');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class);
    }
}
