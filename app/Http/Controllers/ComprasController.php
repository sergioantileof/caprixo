<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ComprasController extends Controller
{

    public function list()
    {
        return view('privado.compras-list');
    }

    public function recepcion()
    {
        return view('privado.compras-recepcion');
    } 
}
