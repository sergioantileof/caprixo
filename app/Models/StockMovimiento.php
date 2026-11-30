<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'fecha', 'tipo', 'motivo', 'materia_prima_id', 'subproducto_id',
    'cantidad', 'costo_unitario', 'documento', 'proveedor_id', 'nota', 'user_id',
])]
class StockMovimiento extends Model
{
    protected $table = 'stock_movimientos';

    protected function casts(): array
    {
        return [
            'fecha'          => 'datetime',
            'cantidad'       => 'float',
            'costo_unitario' => 'float',
        ];
    }

    public function materiaPrima(): BelongsTo
    {
        return $this->belongsTo(MateriaPrima::class);
    }

    public function subproducto(): BelongsTo
    {
        return $this->belongsTo(Subproducto::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
