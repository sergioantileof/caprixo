<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ClientesController extends Controller
{

    public function list()
    {
        return view('privado.clientes-list');
    }

}
