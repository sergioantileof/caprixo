<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['titulo', 'slug', 'imagen', 'descripcion', 'publico', 'activo', 'categoria_id', 'created_at', 'created_at'])]
class Subcategoria extends Model
{
    
    public function categoria(): HasOne
    {
        return $this->hasOne(Categoria::class, 'id', 'categoria_id')->where("publico", "=", true);
    }

    public function categoriaAdmin(): HasOne
    {
        return $this->hasOne(Categoria::class, 'id', 'categoria_id');
    }    

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'subcategoria_id', 'id')->where("publico", "=", true);
    }

    // public function subproductos(): HasManyThrough
    // {
    //     return $this->hasManyThrough(
    //         Subproducto::class,//Modelo final al que queremos llegar
    //         Producto::class,//Modelo intermedio
    //         'subcategoria_id',//Llave foránea en la tabla intermedia (users)
    //         'producto_id'//Llave foránea en la tabla final (articles)
    //     );
    // }
}
