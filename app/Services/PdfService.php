<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

/** Genera PDFs desde vistas Blade con dompdf (composer require dompdf/dompdf). */
class PdfService
{
    public static function generar(string $vista, array $datos, string $papel = 'A4', string $orientacion = 'portrait'): string
    {
        $o = new Options();
        $o->set('defaultFont', 'DejaVu Sans');      // incluye tildes, ñ y símbolos
        $o->set('isRemoteEnabled', false);
        $o->set('isHtml5ParserEnabled', true);

        $pdf = new Dompdf($o);
        $pdf->loadHtml(view($vista, $datos)->render(), 'UTF-8');
        $pdf->setPaper($papel, $orientacion);
        $pdf->render();

        return $pdf->output();
    }

    public static function respuesta(string $contenido, string $nombreArchivo, bool $descargar = false): Response
    {
        return response($contenido, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => ($descargar ? 'attachment' : 'inline') . '; filename="' . $nombreArchivo . '"',
        ]);
    }
}
