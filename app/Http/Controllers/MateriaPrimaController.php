<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class MateriaPrimaController extends Controller
{
    public function list()
    {
        return view('privado.materia-prima');
    }
    
    public function crear()
    {
        return view('privado.materia-prima-crear');
    }

}
