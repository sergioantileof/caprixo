<?php

namespace App\Http\Controllers;

class StockController extends Controller
{
    public function panel()
    {
        return view('privado.stock-panel');
    }

    public function inventario()
    {
        return view('privado.stock-inventario');
    }

    public function movimientos()
    {
        return view('privado.stock-movimientos');
    }

    public function conteo()
    {
        return view('privado.stock-conteo');
    }

    public function configuracion()
    {
        return view('privado.stock-configuracion');
    }
}
