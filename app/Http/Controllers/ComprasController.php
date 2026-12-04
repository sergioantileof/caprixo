<?php

namespace App\Http\Controllers;

use App\Models\FacturaCarga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ComprasController extends Controller
{

    public function list()
    {
        return view('privado.compras-list');
    }

    /** Panel de estadísticas de compras */
    public function estadisticas()
    {
        return view('privado.compras-estadisticas');
    }

    public function recepcion()
    {
        return view('privado.compras-recepcion');
    }

    /** Listado y monitoreo de facturas pre-cargadas */
    public function facturas()
    {
        return view('privado.compras-facturas');
    }

    /** Subir o fotografiar facturas */
    public function facturaSubir()
    {
        return view('privado.compras-factura-subir');
    }

    /** Revisar y aprobar una pre-carga */
    public function facturaRevisar(FacturaCarga $carga)
    {
        return view('privado.compras-factura-revisar', compact('carga'));
    }

    /** Imagen / PDF original de la factura (disco privado, solo usuarios del panel) */
    public function facturaArchivo(FacturaCarga $carga)
    {
        $disco = Storage::disk(config('facturas.disco'));
        abort_unless($disco->exists($carga->archivo_path), 404);

        return $disco->response($carga->archivo_path, $carga->archivo_nombre, [
            'Content-Type' => $carga->archivo_mime,
            'Content-Disposition' => 'inline; filename="' . addslashes($carga->archivo_nombre) . '"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
