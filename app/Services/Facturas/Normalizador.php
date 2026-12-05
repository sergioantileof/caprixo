<?php

namespace App\Services\Facturas;

use App\Services\RutService;

/**
 * Convierte lo que devolvió la IA en datos limpios y calculados (lógica pura, sin base de datos).
 *
 * La IA solo transcribe lo impreso (importes, y si incluyen o no IVA). Los cálculos (neto, IVA, precio unitario
 * neto, totales) se hacen aquí para que sean exactos y verificables, y todo lo que no cuadra queda en `advertencias`.
 */
final class Normalizador
{
    public const MEDIOS_PAGO = ['efectivo', 'debito', 'credito', 'transferencia', 'cheque', 'por_pagar'];

    /** Importe o cantidad escritos de cualquier forma ("24.300", "1,15", "5.789,916", 1.15, null) → float|null */
    public static function numero(mixed $v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }

        $s = trim(str_replace(['$', ' ', "\u{a0}"], '', (string) $v));
        $neg = str_starts_with($s, '-') || (str_starts_with($s, '(') && str_ends_with($s, ')'));
        $s = ltrim($s, '-+()');
        $s = rtrim($s, ')');

        if ($s === '' || !preg_match('/^[0-9.,]+$/', $s)) {
            return null;
        }

        $punto = substr_count($s, '.');
        $coma = substr_count($s, ',');

        if ($punto && $coma) {
            // el último separador es el decimal
            if (strrpos($s, ',') > strrpos($s, '.')) {
                $s = str_replace(',', '.', str_replace('.', '', $s));
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif ($coma) {
            $s = $coma === 1 ? str_replace(',', '.', $s) : str_replace(',', '', $s);
        } elseif ($punto) {
            // "24.300" y "1.234.567" son miles; "1.15" es decimal
            if ($punto > 1 || preg_match('/^\d{1,3}\.\d{3}$/', $s)) {
                $s = str_replace('.', '', $s);
            }
        }

        return $neg ? -(float) $s : (float) $s;
    }

    public static function entero(mixed $v): int
    {
        return (int) round(self::numero($v) ?? 0);
    }

    /** Fecha en cualquier formato habitual → Y-m-d o null */
    public static function fecha(mixed $v): ?string
    {
        if (!is_string($v) || trim($v) === '') {
            return null;
        }
        $v = trim($v);

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m)) {
            [$a, $mes, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{2,4})/', $v, $m)) {
            [$d, $mes, $a] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            if ($a < 100) {
                $a += 2000;
            }
        } else {
            return null;
        }

        return checkdate($mes, $d, $a) ? sprintf('%04d-%02d-%02d', $a, $mes, $d) : null;
    }

    public static function medioPago(mixed $v): ?string
    {
        $v = mb_strtolower(trim((string) $v));
        $v = strtr($v, ['é' => 'e', 'í' => 'i', 'ó' => 'o', 'á' => 'a']);

        return match (true) {
            $v === '' || $v === 'desconocido' || $v === 'otro' => null,
            str_contains($v, 'efectivo') => 'efectivo',
            str_contains($v, 'debito') => 'debito',
            str_contains($v, 'credito') && (str_contains($v, 'proveedor') || str_contains($v, 'dias') || str_contains($v, 'cuenta')) => 'por_pagar',
            str_contains($v, 'credito') || str_contains($v, 'tarjeta') => 'credito',
            str_contains($v, 'transfer') => 'transferencia',
            str_contains($v, 'cheque') => 'cheque',
            str_contains($v, 'pagar') || str_contains($v, 'cuenta') => 'por_pagar',
            default => null,
        };
    }

    public static function tipoDocumento(mixed $v): string
    {
        $v = mb_strtolower(trim((string) $v));
        $v = strtr($v, ['é' => 'e', 'í' => 'i', 'ó' => 'o', 'á' => 'a', ' ' => '_']);

        return match (true) {
            str_contains($v, 'nota') && str_contains($v, 'credito') => 'nota_credito',
            str_contains($v, 'guia') => 'guia_despacho',
            str_contains($v, 'boleta') => 'boleta',
            str_contains($v, 'voucher') || str_contains($v, 'comprobante') || str_contains($v, 'vale') || str_contains($v, 'ticket') => 'voucher',
            str_contains($v, 'exenta') => 'factura_exenta',
            default => 'factura',
        };
    }

    /**
     * @param array<string,mixed> $raw     respuesta de la IA (ver TranscriptorService::esquema)
     * @param array{iva?:float,tolerancia?:int,rut_empresa?:string,hoy?:string} $op
     * @return array{encabezado:array<string,mixed>,lineas:array<int,array<string,mixed>>,advertencias:array<int,string>}
     */
    public static function normalizar(array $raw, array $op = []): array
    {
        $iva = (float) ($op['iva'] ?? 0.19);
        $tol = (int) ($op['tolerancia'] ?? 3);
        $hoy = $op['hoy'] ?? date('Y-m-d');
        $rutEmpresa = RutService::separar((string) ($op['rut_empresa'] ?? ''));
        $adv = [];

        // ---------- Proveedor (con detección de emisor/receptor invertidos)
        $prov = (array) ($raw['proveedor'] ?? []);
        $rec = (array) ($raw['receptor'] ?? []);
        $p = RutService::separar((string) ($prov['rut'] ?? ''));
        $r = RutService::separar((string) ($rec['rut'] ?? ''));

        if ($rutEmpresa && $p && $p['rut'] === $rutEmpresa['rut']) {
            if ($r && $r['rut'] !== $rutEmpresa['rut']) {
                [$prov, $rec, $p, $r] = [$rec, $prov, $r, $p];
                $adv[] = 'La IA identificó a tu empresa como proveedor; se intercambiaron proveedor y receptor. Revisa los datos.';
            } else {
                $adv[] = 'El RUT del proveedor es el de tu propia empresa. Corrígelo.';
            }
        }

        if (!$p) {
            $adv[] = 'No se pudo leer el RUT del proveedor.';
        } elseif (RutService::calcularDv($p['rut']) !== $p['dv']) {
            $adv[] = 'El RUT del proveedor (' . RutService::formatear($p['rut'], $p['dv']) . ') no tiene un dígito verificador válido: puede estar mal leído.';
        }

        // ---------- Documento
        $tipo = self::tipoDocumento($raw['tipo_documento'] ?? 'factura');
        $numero = self::numero($raw['numero_documento'] ?? null);
        $numero = $numero !== null && $numero > 0 ? (int) $numero : null;
        if ($numero === null) {
            $adv[] = 'No se pudo leer el número del documento.';
        }

        $fecha = self::fecha($raw['fecha_emision'] ?? null);
        if ($fecha === null) {
            $adv[] = 'No se pudo leer la fecha de emisión.';
        } elseif ($fecha > $hoy) {
            $adv[] = 'La fecha de emisión (' . $fecha . ') es futura.';
        }
        if ($tipo === 'nota_credito') {
            $adv[] = 'Es una nota de crédito: no se registra como compra. Recházala o regístrala manualmente.';
        }

        // ---------- Líneas
        $lineas = [];
        $sumaNeto = 0;
        $n = 0;
        foreach ((array) ($raw['lineas'] ?? []) as $l) {
            $l = (array) $l;
            $desc = trim((string) ($l['descripcion'] ?? ''));
            if ($desc === '') {
                continue;
            }
            $n++;

            $cant = self::numero($l['cantidad'] ?? null);
            if ($cant === null || $cant <= 0) {
                $cant = 1.0;
                $adv[] = "Línea {$n} ({$desc}): no se leyó la cantidad; se asumió 1.";
            }

            $importeConIva = (bool) ($l['importe_incluye_iva'] ?? false);
            $importe = self::numero($l['importe_linea'] ?? null);
            $precio = self::numero($l['precio_unitario'] ?? null);
            if ($importe === null && $precio !== null) {
                $importe = $precio * $cant;
                $importeConIva = (bool) ($l['precio_incluye_iva'] ?? false);
            }
            $importe ??= 0.0;

            $descuento = abs(self::numero($l['descuento_linea'] ?? null) ?? 0.0);
            $exenta = (bool) ($l['exenta'] ?? false);

            $divisor = ($importeConIva && !$exenta) ? 1 + $iva : 1.0;
            $netoBruto = (int) round($importe / $divisor);
            $descNeto = (int) round($descuento / $divisor);
            $neto = max(0, $netoBruto - $descNeto);
            $ivaLinea = $exenta ? 0 : (int) round($neto * $iva);

            $lineas[] = [
                'linea'                => $n,
                'codigo'               => ($c = trim((string) ($l['codigo'] ?? ''))) !== '' ? mb_substr($c, 0, 60) : null,
                'descripcion'          => mb_substr($desc, 0, 255),
                'cantidad'             => round($cant, 3),
                'unidad'               => ($u = trim((string) ($l['unidad'] ?? ''))) !== '' ? mb_substr($u, 0, 20) : null,
                'precio_unitario_neto' => round($netoBruto / $cant, 4),
                'descuento'            => $descNeto,
                'neto'                 => $neto,
                'iva'                  => $ivaLinea,
                'total'                => $neto + $ivaLinea,
                'exenta'               => $exenta,
            ];
            $sumaNeto += $neto;
        }

        if (!$lineas) {
            $adv[] = in_array($tipo, ['boleta', 'voucher'], true)
                ? 'Este ' . ($tipo === 'boleta' ? 'boleta' : 'comprobante') . ' no trae detalle de productos: agrégalo a mano en el paso «Productos».'
                : 'No se leyó ninguna línea de producto.';
        }

        // ---------- Totales
        $t = (array) ($raw['totales'] ?? []);
        $totNeto = self::numero($t['neto'] ?? null);
        $totExento = self::entero($t['exento'] ?? 0);
        $totIva = self::numero($t['iva'] ?? null);
        $totOtros = self::entero($t['otros_impuestos'] ?? 0);
        $totDesc = self::entero($t['descuento_total'] ?? 0);
        $total = self::numero($t['total'] ?? null);

        // Boletas y vouchers: suelen traer solo el total (con IVA). El neto y el IVA se deducen de él.
        if (in_array($tipo, ['boleta', 'voucher'], true) && $totNeto === null && $total !== null && $total > 0) {
            $base = (int) round($total) - $totExento - $totOtros;
            $totNeto = (int) round($base / (1 + $iva));
            if ($totIva === null) {
                $totIva = $base - (int) $totNeto;
            }
        }

        $totNeto = $totNeto !== null ? (int) round($totNeto) : $sumaNeto;
        $totIva = $totIva !== null ? (int) round($totIva) : (int) round($totNeto * $iva);
        $esperadoTotal = $totNeto + $totExento + $totIva + $totOtros;
        if ($total === null) {
            $total = $esperadoTotal;
            $adv[] = 'No se leyó el total; se calculó como neto + IVA + otros impuestos.';
        }
        $total = (int) round($total);

        $tolLineas = max($tol, count($lineas));
        if ($lineas && abs($sumaNeto - $totNeto) > $tolLineas) {
            $adv[] = 'La suma de las líneas (' . self::clp($sumaNeto) . ') no coincide con el neto del documento (' . self::clp($totNeto) . '). Puede faltar una línea o haberse leído mal un importe.';
        }
        if (abs($esperadoTotal - $total) > $tol) {
            $adv[] = 'Neto + exento + IVA + otros impuestos (' . self::clp($esperadoTotal) . ') no coincide con el total (' . self::clp($total) . ').';
        }
        if ($totNeto > 0 && abs($totIva - (int) round($totNeto * $iva)) > $tol && $totExento === 0) {
            $adv[] = 'El IVA leído (' . self::clp($totIva) . ') no es el ' . round($iva * 100) . '% del neto.';
        }

        $conf = $raw['confianza'] ?? null;
        $conf = is_numeric($conf) ? max(0, min(100, (int) $conf)) : null;
        if (($raw['legible'] ?? true) === false) {
            $adv[] = 'La IA indica que la imagen no es del todo legible. Revisa cada dato contra la imagen.';
        }
        if ($conf !== null && $conf < 70) {
            $adv[] = "Confianza baja de la lectura ({$conf}%).";
        }
        if (!empty($raw['observaciones'])) {
            $adv[] = 'Nota de la IA: ' . mb_substr((string) $raw['observaciones'], 0, 300);
        }

        return [
            'encabezado' => [
                'proveedor_rut'    => $p['rut'] ?? null,
                'proveedor_dv'     => $p['dv'] ?? null,
                'proveedor_nombre' => ($nm = trim((string) ($prov['nombre'] ?? ''))) !== '' ? mb_substr($nm, 0, 120) : null,
                'tipo_documento'   => $tipo,
                'numero_documento' => $numero,
                'fecha_documento'  => $fecha,
                'medio_pago'       => self::medioPago($raw['medio_pago'] ?? null),
                'neto'             => $totNeto,
                'exento'           => $totExento,
                'iva'              => $totIva,
                'otros_impuestos'  => $totOtros,
                'descuento'        => $totDesc,
                'total'            => $total,
                'confianza'        => $conf,
            ],
            'lineas'       => $lineas,
            'advertencias' => $adv,
        ];
    }

    public static function clp(int|float $n): string
    {
        return '$' . number_format((int) round($n), 0, ',', '.');
    }
}
