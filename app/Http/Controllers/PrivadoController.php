<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PrivadoController extends Controller
{

    public function micuenta()
    {
        return view('publico.micuenta');
    }

}
