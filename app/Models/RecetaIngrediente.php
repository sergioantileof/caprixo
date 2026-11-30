<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['receta_id', 'materia_prima_id', 'cantidad', 'unidad', 'costo_unitario', 'costo', 'orden'])]
class RecetaIngrediente extends Model
{
    protected function casts(): array
    {
        return [
            'cantidad'       => 'float',
            'costo_unitario' => 'float',
            'costo'          => 'float',
        ];
    }

    public function receta(): BelongsTo
    {
        return $this->belongsTo(Receta::class);
    }

    public function materiaPrima(): BelongsTo
    {
        return $this->belongsTo(MateriaPrima::class);
    }
}
