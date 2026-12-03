<?php

namespace App\Services\Facturas;

/** Sugiere a qué subproducto / materia prima corresponde una línea de factura (lógica pura). */
final class Coincidencias
{
    private const IGNORAR = ['de', 'del', 'la', 'el', 'los', 'las', 'y', 'en', 'con', 'x', 'env', 'local', 'un', 'und', 'unid'];

    /** Minúsculas, sin tildes ni signos, sin palabras de relleno y con plural simple. */
    public static function normalizar(string $texto): string
    {
        return implode(' ', self::tokens($texto));
    }

    /** @return array<int,string> */
    public static function tokens(string $texto): array
    {
        $t = mb_strtolower($texto);
        $t = strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        $t = preg_replace('/[^a-z0-9]+/', ' ', $t) ?? '';

        $out = [];
        foreach (explode(' ', trim($t)) as $w) {
            if ($w === '' || in_array($w, self::IGNORAR, true)) {
                continue;
            }
            if (strlen($w) > 3 && str_ends_with($w, 's')) {
                $w = substr($w, 0, -1);
            }
            $out[$w] = $w;
        }

        return array_values($out);
    }

    /** Parecido entre dos textos, de 0 a 1. */
    public static function puntaje(string $a, string $b): float
    {
        $ta = self::tokens($a);
        $tb = self::tokens($b);
        if (!$ta || !$tb) {
            return 0.0;
        }

        $comunes = count(array_intersect($ta, $tb));
        if ($comunes === 0) {
            return 0.0;
        }

        $contencion = $comunes / min(count($ta), count($tb));
        $jaccard = $comunes / count(array_unique(array_merge($ta, $tb)));

        return round(min(1.0, 0.6 * $contencion + 0.4 * $jaccard), 4);
    }

    /**
     * @param array<int,array{tipo:string,id:int,nombre:string,codigo?:?string}> $candidatos
     * @return array{tipo:string,id:int,nombre:string,score:int,motivo:string}|null
     */
    public static function sugerir(string $descripcion, ?string $codigo, array $candidatos, float $minimo = 0.55): ?array
    {
        $codigo = $codigo !== null ? preg_replace('/\s+/', '', $codigo) : null;

        $mejor = null;
        foreach ($candidatos as $c) {
            if ($codigo && !empty($c['codigo']) && $c['codigo'] === $codigo) {
                return ['tipo' => $c['tipo'], 'id' => $c['id'], 'nombre' => $c['nombre'], 'score' => 100, 'motivo' => 'código de barras'];
            }

            $s = self::puntaje($descripcion, $c['nombre']);
            if ($mejor === null || $s > $mejor['s']) {
                $mejor = ['s' => $s, 'c' => $c];
            }
        }

        if ($mejor === null || $mejor['s'] < $minimo) {
            return null;
        }

        return ['tipo' => $mejor['c']['tipo'], 'id' => $mejor['c']['id'], 'nombre' => $mejor['c']['nombre'], 'score' => (int) round($mejor['s'] * 100), 'motivo' => 'nombre parecido'];
    }
}
