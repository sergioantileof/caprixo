<?php

namespace App\Http\Controllers;

class ReportesController extends Controller
{
    public function ventas()
    {
        return view('privado.reportes-ventas');
    }
}
