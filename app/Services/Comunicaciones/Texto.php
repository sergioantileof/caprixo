<?php

namespace App\Services\Comunicaciones;

/** Reemplazo de variables en plantillas: {{nombre}} (email) y {{1}}, {{2}} (WhatsApp). */
final class Texto
{
    /** Nombres de variables {{nombre}} que aparecen en un texto, sin repetir y en orden. */
    public static function variables(string $texto): array
    {
        preg_match_all('/\{\{\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\}\}/', $texto, $m);

        return array_values(array_unique($m[1]));
    }

    /** Posiciones {{1}}, {{2}}... usadas en un cuerpo de WhatsApp. */
    public static function posiciones(string $texto): array
    {
        preg_match_all('/\{\{\s*(\d+)\s*\}\}/', $texto, $m);
        $n = array_values(array_unique(array_map('intval', $m[1])));
        sort($n);

        return $n;
    }

    /** Reemplaza {{variable}}. Con $html escapa los valores; las variables sin valor quedan vacías. */
    public static function render(string $texto, array $vars, bool $html = false): string
    {
        return preg_replace_callback('/\{\{\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\}\}/', function ($m) use ($vars, $html) {
            $v = (string) ($vars[$m[1]] ?? '');

            return $html ? htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : $v;
        }, $texto);
    }

    /** Parámetros de una plantilla de WhatsApp, en el orden {{1}}, {{2}}... según `variables`. */
    public static function parametrosWsp(array $orden, array $vars): array
    {
        return array_map(function ($nombre) use ($vars) {
            $v = (string) ($vars[$nombre] ?? '');
            // Meta rechaza saltos de línea, tabulaciones y 4+ espacios seguidos dentro de un parámetro
            $v = trim(preg_replace('/\s{2,}|[\r\n\t]+/', ' ', $v));

            return $v === '' ? '-' : $v;
        }, array_values($orden));
    }

    /** Vista previa del cuerpo de WhatsApp con sus parámetros. */
    public static function cuerpoWsp(string $contenido, array $parametros): string
    {
        return preg_replace_callback('/\{\{\s*(\d+)\s*\}\}/', fn ($m) => $parametros[(int) $m[1] - 1] ?? '', $contenido);
    }
}
