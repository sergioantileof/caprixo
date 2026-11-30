<?php

namespace App\Http\Controllers;

class ProveedoresController extends Controller
{
    public function list()
    {
        return view('privado.proveedores-list');
    }
}
