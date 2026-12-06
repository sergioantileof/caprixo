<?php

namespace App\Http\Controllers;

use App\Exports\HaulmerVentasExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class HaulmerController extends Controller
{
    public function index()
    {
        return view('privado.haulmer-ventas');
    }

    public function excel(Request $request)
    {
        $f = (array) $request->input('f', []);

        return Excel::download(new HaulmerVentasExport($f), 'Ventas_POS_' . now()->format('Ymd-His') . '.xlsx');
    }
}
