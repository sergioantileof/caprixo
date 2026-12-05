<?php

namespace App\Http\Controllers;

use App\Exports\VentasAnalisisExport;
use App\Models\AnalisisVenta;
use App\Services\Analisis\VentasDatos;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class AnalisisVentasController extends Controller
{
    public function index()
    {
        return view('privado.analisis-ventas');
    }

    /** Excel con el detalle filtrado. Los filtros llegan en ?f[...] */
    public function excel(Request $request)
    {
        $f = VentasDatos::filtros((array) $request->input('f', []));

        return Excel::download(new VentasAnalisisExport($f), 'Ventas_' . $f['desde'] . '_' . $f['hasta'] . '.xlsx');
    }

    /** JSON con el detalle y el resumen que se envía a Claude. */
    public function json(Request $request)
    {
        $f = VentasDatos::filtros((array) $request->input('f', []));
        $d = VentasDatos::construir($f);

        return response()->json($d, 200, [
            'Content-Disposition' => 'attachment; filename="Ventas_' . $f['desde'] . '_' . $f['hasta'] . '.json"',
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /** Detalle de un análisis ya generado (Excel con sus mismos filtros). */
    public function excelAnalisis(AnalisisVenta $analisis)
    {
        $f = VentasDatos::filtros((array) $analisis->filtros);

        return Excel::download(new VentasAnalisisExport($f), 'Ventas_' . $f['desde'] . '_' . $f['hasta'] . '.xlsx');
    }

    public function pdf(AnalisisVenta $analisis, Request $request)
    {
        abort_unless($analisis->estado === 'listo' && $analisis->conclusion, 404);

        $html = Str::markdown($analisis->conclusion, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
        $pdf = PdfService::generar('pdf.analisis-ventas', [
            'analisis' => $analisis,
            'cuerpo'   => $html,
            'filtros'  => VentasDatos::describir(VentasDatos::filtros((array) $analisis->filtros)),
            'totales'  => $analisis->datosArray()['totales'] ?? null,
        ], 'A4', 'landscape');

        return PdfService::respuesta($pdf, 'Analisis_ventas_' . $analisis->id . '.pdf', $request->boolean('descargar'));
    }
}
