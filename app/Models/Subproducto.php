<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

#[Fillable(["slug", "codigo_barra", "subtitulo", "precio", "tipo_venta", "imagen", "descripcion", "cantidad", "enstock", "publico", "activo", "producto_id", "estado_id", "created_at", "updated_at"])]
class Subproducto extends Model 
{

    public function estado(): HasOne
    {
        return $this->hasOne(Estado::class, 'id', 'estado_id');
    }

    public function producto(): HasOne
    {
        return $this->hasOne(Producto::class, 'id', 'producto_id');
    }

    public function atributos(): HasMany
    {
        return $this->hasMany(SubproductosAtributo::class, 'subproducto_id', 'id')->where('tipo', '=', 'general');
    }

    public function atributosEspecificos(): HasMany
    {
        return $this->hasMany(SubproductosAtributo::class, 'subproducto_id', 'id')->where('tipo', '=', 'especifico');
    }    

    public function imagenes(): HasMany
    {
        return $this->hasMany(SubproductosImagen::class, 'subproducto_id', 'id');
    }

    public function subcategoria(): HasOneThrough
    {
        return $this->hasOneThrough(
            Subcategoria::class,//Modelo final al que queremos llegar
            Producto::class,//Modelo intermedio
            'producto_id',//Llave foránea en la tabla intermedia (users)
            'id'//Llave foránea en la tabla final (articles)
        );
    }

}
