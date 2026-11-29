<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['titulo', 'slug', 'imagen', 'publico', 'activo', 'created_at', 'created_at'])]
class Categoria extends Model
{

    public function subcategorias(): HasMany
    {
        return $this->hasMany(Subcategoria::class, 'categoria_id', 'id')->where("publico", "=", true);
    }

    public function productos(): HasManyThrough
    {
        return $this->hasManyThrough(
            Producto::class,//Modelo final al que queremos llegar
            Subcategoria::class,//Modelo intermedio
            'categoria_id',//Llave foránea en la tabla intermedia (users)
            'subcategoria_id'//Llave foránea en la tabla final (articles)
        )->where("productos.publico", "=", true);
    }

}
