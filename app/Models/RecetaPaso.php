<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['receta_id', 'orden', 'descripcion'])]
class RecetaPaso extends Model
{
    public function receta(): BelongsTo
    {
        return $this->belongsTo(Receta::class);
    }
}
