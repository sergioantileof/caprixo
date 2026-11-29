<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['titulo', 'valor', 'tipo', 'subproducto_id', 'created_at', 'updated_at'])]
class SubproductosAtributo extends Model
{
    //
}
