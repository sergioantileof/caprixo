<?php

namespace App\Services;

use Illuminate\Support\Facades\Session;

class TextosService 
{

    public static function generaTitulo(?string $categoria, ?string $subcategoria = NULL, ?string $producto = NULL, ?string $subproducto = NULL): string
    {

        $matrizTitulos = [strtolower($categoria), strtolower($subcategoria), strtolower($producto), strtolower($subproducto)];
        $matrizTitulosFiltrados = array_unique($matrizTitulos);
        $nombreFinal = implode(" ", $matrizTitulosFiltrados);
    
        return ucwords($nombreFinal);

    }

}