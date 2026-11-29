<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProductosController extends Controller
{
    
    public function subproductos()
    {
        return view('privado.subproducto-list');
    }

    public function productos()
    {
        return view('privado.producto-list');
    }

    public function categorias()
    {
        return view('privado.categoria-list');
    }

    public function subcategorias()
    {
        return view('privado.subcategoria-list');
    }

}
