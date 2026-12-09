<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PedidosController extends Controller
{

    public function list()
    {
        return view('privado.pedidos-list');
    }

    public function caja()
    {
        return view('privado.pedidos-caja');
    }    

    public function editar()
    {
        return view('privado.pedidos-editar');
    }

}
