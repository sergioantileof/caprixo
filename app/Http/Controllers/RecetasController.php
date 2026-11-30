<?php

namespace App\Http\Controllers;

class RecetasController extends Controller
{
    public function list()
    {
        return view('privado.recetas-list');
    }

    public function crear()
    {
        return view('privado.recetas-form', ['recetaId' => null]);
    }

    public function editar(int $recetaId)
    {
        return view('privado.recetas-form', ['recetaId' => $recetaId]);
    }
}
