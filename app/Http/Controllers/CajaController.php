<?php

namespace App\Http\Controllers;

use App\Exports\CajasExport;
use App\Models\Caja;
use App\Models\CajaMovimiento;
use App\Models\User;
use App\Services\CajaService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class CajaController extends Controller
{
    public function __construct(private CajaService $svc)
    {
    }

    public function listado()
    {
        return view('privado.caja-listado');
    }

    /** El responsable de la caja o un administrador. */
    private function autorizar(Caja $caja): void
    {
        $u = Auth::user();
        abort_unless($u && ($u->admin || (int) $caja->user_id === (int) $u->id), 403);
    }

    public function retiroPdf(CajaMovimiento $movimiento)
    {
        $caja = $movimiento->caja()->with('responsable')->firstOrFail();
        $this->autorizar($caja);
        $movimiento->load('usuario');

        $pdf = PdfService::generar('pdf.caja.movimiento', ['mov' => $movimiento, 'caja' => $caja], 'A5', 'portrait');

        return PdfService::respuesta($pdf, 'comprobante-' . $movimiento->id . '.pdf');
    }

    public function informePdf(Caja $caja)
    {
        $this->autorizar($caja);
        $caja->load(['responsable', 'cerradaPor', 'aprobadaPor', 'movimientos.usuario']);

        $anuladas = DB::table('pedido_encabezados')->where('caja_id', $caja->id)
            ->where('estado_id', config('caja.estado_anulado'))->orderBy('id')->get();

        $pdf = PdfService::generar('pdf.caja.informe', [
            'caja' => $caja, 'resumen' => $this->svc->resumen($caja), 'anuladas' => $anuladas,
        ]);

        return PdfService::respuesta($pdf, 'caja-' . $caja->id . '.pdf');
    }

    private function filtros(Request $r): array
    {
        $d = $r->validate([
            'desde'   => ['nullable', 'date'],
            'hasta'   => ['nullable', 'date'],
            'user_id' => ['nullable', 'integer'],
            'estado'  => ['nullable', 'in:abierta,cerrada'],
        ]);

        return array_filter($d, fn ($v) => $v !== null && $v !== '');
    }

    private function filas(Request $r): array
    {
        $u = Auth::user();
        $f = $this->filtros($r);
        $cajas = $this->svc->consulta($f, $u->admin ? null : (int) $u->id)->limit(5000)->get();

        return [$f, $this->svc->filas($cajas)];
    }

    public function listadoPdf(Request $request)
    {
        [$f, $filas] = $this->filas($request);

        $pdf = PdfService::generar('pdf.caja.listado', [
            'filtros'     => $f + ['desde' => null, 'hasta' => null, 'estado' => null],
            'filas'       => $filas,
            'tot'         => $this->svc->totalesFilas($filas),
            'medios'      => config('caja.medios'),
            'responsable' => !empty($f['user_id']) ? optional(User::find($f['user_id']))->name : null,
        ], 'A4', 'landscape');

        return PdfService::respuesta($pdf, 'cajas-' . now()->format('Ymd-His') . '.pdf', true);
    }

    public function listadoExcel(Request $request)
    {
        [, $filas] = $this->filas($request);

        return Excel::download(new CajasExport($filas), 'cajas-' . now()->format('Ymd-His') . '.xlsx');
    }
}
