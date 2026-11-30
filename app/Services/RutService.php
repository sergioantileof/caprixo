<?php

namespace App\Services;

class RutService
{
    /**
     * Separa un RUT escrito de cualquier forma ("12.345.678-5", "12345678-5", "123456785")
     * en cuerpo numérico y dígito verificador. Devuelve null si el formato no sirve.
     */
    public static function separar(string $texto): ?array
    {
        $limpio = strtoupper(preg_replace('/[^0-9kK]/', '', $texto));

        if (strlen($limpio) < 2) {
            return null;
        }

        $dv = substr($limpio, -1);
        $cuerpo = substr($limpio, 0, -1);

        if (! ctype_digit($cuerpo) || strlen($cuerpo) > 8) {
            return null;
        }

        return ['rut' => (int) $cuerpo, 'dv' => $dv];
    }

    /** Dígito verificador por módulo 11. */
    public static function calcularDv(int $rut): string
    {
        $suma = 0;
        $multiplicador = 2;

        foreach (array_reverse(str_split((string) $rut)) as $digito) {
            $suma += ((int) $digito) * $multiplicador;
            $multiplicador = $multiplicador === 7 ? 2 : $multiplicador + 1;
        }

        return match (11 - ($suma % 11)) {
            11 => '0',
            10 => 'K',
            default => (string) (11 - ($suma % 11)),
        };
    }

    public static function esValido(string $texto): bool
    {
        $partes = self::separar($texto);

        return $partes !== null
            && $partes['rut'] > 0
            && self::calcularDv($partes['rut']) === $partes['dv'];
    }

    public static function formatear(int $rut, string $dv): string
    {
        return number_format($rut, 0, ',', '.') . '-' . strtoupper($dv);
    }
}
