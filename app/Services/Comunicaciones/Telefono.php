<?php

namespace App\Services\Comunicaciones;

/** Normaliza celulares chilenos al formato E.164 sin "+" que usa WhatsApp (56912345678). */
final class Telefono
{
    public static function normalizar(?string $valor, string $pais = '56'): ?string
    {
        $d = preg_replace('/\D/', '', (string) $valor);

        if ($d === '') {
            return null;
        }
        if (strlen($d) === 9 && $d[0] === '9') {            // 912345678
            return $pais . $d;
        }
        if (strlen($d) === 11 && str_starts_with($d, $pais . '9')) { // 56912345678
            return $d;
        }
        if (strlen($d) === 10 && str_starts_with($d, '0') && $d[1] === '9') { // 0912345678
            return $pais . substr($d, 1);
        }

        return null; // fijos o formatos que no se pueden usar en WhatsApp
    }

    /** Formas en que ese número puede estar guardado en users.celular (VARCHAR 11). */
    public static function candidatos(string $e164, string $pais = '56'): array
    {
        $lista = [$e164];
        if (str_starts_with($e164, $pais) && strlen($e164) === strlen($pais) + 9) {
            $lista[] = substr($e164, strlen($pais));
        }

        return $lista;
    }

    public static function formatear(string $e164): string
    {
        return preg_match('/^56(9)(\d{4})(\d{4})$/', $e164, $m) ? "+56 {$m[1]} {$m[2]} {$m[3]}" : '+' . $e164;
    }
}
