<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(["slug", "titulo", "publico", "activo", "subcategoria_id", "created_at", "updated_at"])]
class Producto extends Model
{

    public function subcategoria(): HasOne
    {
        return $this->hasOne(Subcategoria::class, 'id', 'subcategoria_id');
    }

    public function subproductos(): HasMany
    {
        return $this->hasMany(Subproducto::class, 'producto_id', 'id')->where("publico", "=", true);
    }
}
