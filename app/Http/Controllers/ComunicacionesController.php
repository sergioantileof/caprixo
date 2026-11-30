<?php

namespace App\Http\Controllers;

use App\Exports\ComunicacionesExport;
use App\Models\WspMensaje;
use App\Services\Comunicaciones\ComunicacionService;
use App\Services\Comunicaciones\WhatsappCloudService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Maatwebsite\Excel\Facades\Excel;

class ComunicacionesController extends Controller
{
    public function panel()        { return view('privado.comunicaciones-panel'); }
    public function plantillas()   { return view('privado.comunicaciones-plantillas'); }
    public function enviar()       { return view('privado.comunicaciones-enviar'); }
    public function campanas()     { return view('privado.comunicaciones-campanas'); }
    public function campana(int $campanaId) { return view('privado.comunicaciones-campana', compact('campanaId')); }
    public function historial()    { return view('privado.comunicaciones-historial'); }
    public function chat(?int $conversacionId = null) { return view('privado.comunicaciones-chat', compact('conversacionId')); }
    public function consentimientos() { return view('privado.comunicaciones-consentimientos'); }

    /** Excel con resumen y detalle de envíos del periodo. */
    public function exportar(Request $r, ComunicacionService $svc)
    {
        $d = $r->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
            'canal' => ['nullable', 'in:email,whatsapp'],
        ]);

        return Excel::download(
            new ComunicacionesExport($svc, $d['desde'] ?? null, $d['hasta'] ?? null, $d['canal'] ?? null),
            'comunicaciones-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    /** Archivos que envía el cliente por WhatsApp (se piden a Meta con el token del servidor). */
    public function media(WspMensaje $mensaje, WhatsappCloudService $wsp)
    {
        abort_unless($mensaje->media_id && $mensaje->direccion === 'entrante', 404);

        [$bin, $mime] = Cache::remember('wsp-media-' . $mensaje->media_id, now()->addMinutes(20), fn () => $wsp->descargarMedia($mensaje->media_id));

        return response($bin, 200, [
            'Content-Type'           => $mime,
            'Content-Disposition'    => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
