<?php

namespace App\Services\Facturas;

/** Prepara el archivo para enviarlo a la IA: corrige la orientación del celular y reduce el tamaño. */
class ImagenService
{
    public const MIMES = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

    /** Tipo real del archivo (no el que dice el navegador). */
    public static function mimeReal(string $contenido): ?string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contenido) ?: null;

        return in_array($mime, self::MIMES, true) ? $mime : null;
    }

    /**
     * @return array{tipo:string,media_type:string,data:string}  tipo = image | document
     */
    public static function preparar(string $contenido, string $mime, int $maxLado = 2200): array
    {
        if ($mime === 'application/pdf') {
            if (strlen($contenido) > 30 * 1024 * 1024) {
                throw new TranscripcionException('El PDF supera el tamaño que acepta la IA (30 MB).');
            }

            return ['tipo' => 'document', 'media_type' => $mime, 'data' => base64_encode($contenido)];
        }

        if (!function_exists('imagecreatefromstring')) {
            // Sin GD se envía tal cual (la IA acepta hasta 5 MB por imagen)
            if (strlen($contenido) > 5 * 1024 * 1024) {
                throw new TranscripcionException('La imagen pesa más de 5 MB y el servidor no tiene la extensión GD para reducirla.');
            }

            return ['tipo' => 'image', 'media_type' => $mime, 'data' => base64_encode($contenido)];
        }

        $img = @imagecreatefromstring($contenido);
        if ($img === false) {
            throw new TranscripcionException('No se pudo abrir la imagen (¿está dañada?).');
        }

        // Orientación EXIF: las fotos del celular suelen venir "acostadas"
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $tmp = @fopen('php://memory', 'r+');
            if ($tmp) {
                fwrite($tmp, $contenido);
                rewind($tmp);
                $exif = @exif_read_data($tmp);
                fclose($tmp);
                $giro = match ((int) ($exif['Orientation'] ?? 1)) {3 => 180, 6 => -90, 8 => 90, default => 0};
                if ($giro !== 0) {
                    $rotada = imagerotate($img, $giro, 0);
                    if ($rotada !== false) {
                        $img = $rotada;
                    }
                }
            }
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $mayor = max($w, $h);
        if ($mayor > $maxLado) {
            $esc = $maxLado / $mayor;
            $nuevo = imagescale($img, max(1, (int) round($w * $esc)), max(1, (int) round($h * $esc)), IMG_BICUBIC);
            if ($nuevo !== false) {
                $img = $nuevo;
            }
        }

        // Fondo blanco (PNG con transparencia) y salida JPEG
        $lienzo = imagecreatetruecolor(imagesx($img), imagesy($img));
        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
        imagecopy($lienzo, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));

        ob_start();
        imagejpeg($lienzo, null, 88);
        $jpeg = (string) ob_get_clean();

        return ['tipo' => 'image', 'media_type' => 'image/jpeg', 'data' => base64_encode($jpeg)];
    }
}
