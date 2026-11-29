<?php

namespace App\Services;

use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;

class GestionPuntosClienteService 
{

    public static function calcularPuntos(): array
    {
        
        $puntosMeta = 8;//Meta
        $puntos = 0;//Inicia con valor 0
        $user = Auth::user();
        $pedidos = $user->pedidos->count();
        $puntos = round(($pedidos / $puntosMeta) * 100, 0);
        $restantes = $puntosMeta - $pedidos;

        return ["avance" => $puntos."%", "pedidos" => $pedidos, "restantes" => $restantes];
    } 


}