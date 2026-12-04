<?php

namespace App\Services\Facturas;

use App\Models\FacturaCarga;
use App\Models\FacturaCargaItem;
use App\Models\FacturaItemAlias;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use DomainException;

/**
 * Facturas que agrupan varios productos en una sola fila ("insumos, pedido #2217").
 * El detalle real (correo, pedido, guía) se pega como texto, se interpreta en productos y el neto
 * de la fila original se reparte entre ellos, de modo que la compra sigue cuadrando con la factura.
 */
class DetalleLineaService
{
    public function __construct(private FacturaCargaService $cargas)
    {
    }

    /* ------------------------------------------------------------------ */
    /*  Interpretación del texto                                           */
    /* ------------------------------------------------------------------ */

    /**
     * Interpreta el detalle pegado. Primero con reglas (formato "descripción × cantidad  $importe", típico de
     * correos de tiendas en línea); si no se reconoce nada, con la IA.
     *
     * @return array{items: array<int,array{descripcion:string,cantidad:float,unidad:string,importe:int}>, origen:string}
     */
    public function interpretar(string $texto): array
    {
        $items = self::parsearTexto($texto);
        if ($items) {
            return ['items' => $items, 'origen' => 'reglas'];
        }

        return ['items' => $this->conIA($texto), 'origen' => 'ia'];
    }

    /** Importe escrito como "$30,000", "30.000" o "1.234,50" → entero. */
    public static function importe(string $t): int
    {
        $s = trim(str_replace(['$', ' ', "\u{a0}"], '', $t));
        if ($s === '' || !preg_match('/^[0-9.,]+$/', $s)) {
            return 0;
        }
        // Un solo tipo de separador seguido de exactamente 3 dígitos = miles (CLP no tiene decimales)
        if (preg_match('/^\d{1,3}([.,]\d{3})+$/', $s)) {
            return (int) preg_replace('/[.,]/', '', $s);
        }
        if (preg_match('/^\d+$/', $s)) {
            return (int) $s;
        }
        $s = str_replace('.', '', $s);   // 1.234,50
        $s = str_replace(',', '.', $s);

        return (int) round((float) $s);
    }

    /** Reglas para "Descripción × N   $importe" (el importe es el total de esa fila). */
    public static function parsearTexto(string $texto): array
    {
        $items = [];
        foreach (preg_split('/\R/u', $texto) as $linea) {
            $linea = trim(preg_replace('/[ \t\x{a0}]+/u', ' ', $linea));
            if ($linea === '') {
                continue;
            }
            if (preg_match('/^(.+?)\s[×xX]\s?(\d+(?:[.,]\d+)?)\s+\$?\s?([0-9][0-9.,]*)$/u', $linea, $m)) {
                $cant = (float) str_replace(',', '.', $m[2]);
                $imp = self::importe($m[3]);
                $desc = trim($m[1], " -–:\t");
                if ($desc !== '' && $cant > 0 && $imp > 0) {
                    $items[] = ['descripcion' => mb_substr($desc, 0, 255), 'cantidad' => $cant, 'unidad' => '', 'importe' => $imp];
                }
            }
        }

        return $items;
    }

    private function conIA(string $texto): array
    {
        $clave = config('facturas.api_key');
        if (!$clave) {
            throw new DomainException('No reconocí el formato del detalle y falta ANTHROPIC_API_KEY para interpretarlo con la IA.');
        }

        $esquema = [
            'name' => 'registrar_detalle',
            'description' => 'Registra los productos del detalle.',
            'input_schema' => [
                'type' => 'object',
                'properties' => ['productos' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                    'descripcion' => ['type' => 'string'],
                    'cantidad' => ['type' => 'number', 'description' => 'Cantidad comprada de esa fila (packs o unidades, tal como se vende)'],
                    'unidad' => ['type' => 'string'],
                    'importe' => ['type' => 'number', 'description' => 'Importe TOTAL de la fila, tal como aparece (no el precio por artículo)'],
                ], 'required' => ['descripcion', 'cantidad', 'importe']]]],
                'required' => ['productos'],
            ],
        ];

        try {
            $resp = Http::withHeaders(['x-api-key' => $clave, 'anthropic-version' => '2023-06-01'])
                ->timeout(60)->acceptJson()->asJson()
                ->post((string) config('facturas.api_url'), [
                    'model' => (string) config('facturas.modelo'),
                    'max_tokens' => 2048,
                    'system' => 'Extraes los productos de un detalle de compra (correo, pedido, guía). Una fila por producto; el importe es el total de la fila, no el precio por artículo. No inventes filas ni cifras. Responde SOLO llamando a registrar_detalle.',
                    'tools' => [$esquema],
                    'tool_choice' => ['type' => 'auto'],
                    'messages' => [['role' => 'user', 'content' => $texto]],
                ]);
        } catch (ConnectionException $e) {
            throw new DomainException('No hubo conexión con la IA: ' . $e->getMessage());
        }
        if (!$resp->successful()) {
            throw new DomainException('Error de la IA (' . $resp->status() . '): ' . ($resp->json('error.message') ?? 'sin detalle'));
        }

        $prod = null;
        foreach ((array) $resp->json('content') as $b) {
            if (($b['type'] ?? '') === 'tool_use') {
                $prod = $b['input']['productos'] ?? null;
            }
        }
        $items = [];
        foreach ((array) $prod as $p) {
            $imp = (int) round((float) ($p['importe'] ?? 0));
            $cant = (float) ($p['cantidad'] ?? 0);
            if (trim((string) ($p['descripcion'] ?? '')) !== '' && $cant > 0 && $imp > 0) {
                $items[] = ['descripcion' => mb_substr(trim($p['descripcion']), 0, 255), 'cantidad' => $cant, 'unidad' => (string) ($p['unidad'] ?? ''), 'importe' => $imp];
            }
        }
        if (!$items) {
            throw new DomainException('No pude identificar productos en ese texto. Agrégalos a mano.');
        }

        return $items;
    }

    /* ------------------------------------------------------------------ */
    /*  Reparto del neto                                                   */
    /* ------------------------------------------------------------------ */

    /**
     * Reparte el neto de la fila original entre los productos.
     *
     * modo "prorratear": todo el neto se reparte según el peso de cada importe (el despacho u otros cargos
     *                    quedan incluidos en el costo de cada producto).
     * modo "aparte": cada producto toma su importe (sin IVA si $incluyeIva) y la diferencia con la fila
     *                original pasa a una línea "Despacho / diferencia".
     *
     * @param array<int,array{importe:int|float}> $items
     * @return array{netos:array<int,int>, resto:int}   resto > 0 solo en modo "aparte"
     */
    public static function repartir(int $netoLinea, array $items, bool $incluyeIva, string $modo, float $iva = 0.19): array
    {
        $n = count($items);
        if ($n === 0) {
            return ['netos' => [], 'resto' => 0];
        }
        $pesos = array_map(fn ($i) => max(0.0, (float) $i['importe']), $items);
        $suma = array_sum($pesos);

        if ($modo === 'aparte' && $suma > 0) {
            $base = array_map(fn ($p) => (int) round($incluyeIva ? $p / (1 + $iva) : $p), $pesos);
            $resto = $netoLinea - array_sum($base);
            if ($resto > 3) {
                return ['netos' => $base, 'resto' => $resto];
            }
            if ($resto >= -3) {                       // diferencia de redondeo: la absorbe el último
                $base[$n - 1] += $resto;
                return ['netos' => $base, 'resto' => 0];
            }
            // los importes superan a la fila: no tiene sentido separar, se prorratea
        }

        $netos = [];
        $acum = 0;
        for ($k = 0; $k < $n; $k++) {
            if ($k === $n - 1) {
                $netos[] = $netoLinea - $acum;
            } else {
                $v = $suma > 0 ? (int) round($netoLinea * $pesos[$k] / $suma) : (int) round($netoLinea / $n);
                $netos[] = $v;
                $acum += $v;
            }
        }

        return ['netos' => $netos, 'resto' => 0];
    }

    /* ------------------------------------------------------------------ */
    /*  Aplicar                                                            */
    /* ------------------------------------------------------------------ */

    /**
     * Reemplaza una línea de la carga por varias, repartiendo su neto, y renumera.
     *
     * @param array<int,array{descripcion:string,cantidad:float|int|string,unidad:string,importe:int|float|string}> $items
     */
    public function dividir(FacturaCargaItem $original, array $items, bool $incluyeIva, string $modo, int $userId = 0): int
    {
        $carga = FacturaCarga::findOrFail($original->carga_id);
        if (!$carga->editable()) {
            throw new DomainException('Esta carga ya no se puede editar.');
        }

        $limpios = [];
        foreach ($items as $it) {
            $desc = trim((string) ($it['descripcion'] ?? ''));
            $cant = (float) str_replace(',', '.', (string) ($it['cantidad'] ?? 0));
            $imp = (float) ($it['importe'] ?? 0);
            if ($desc === '' || $cant <= 0) {
                throw new DomainException('Cada producto necesita descripción y cantidad mayor a cero.');
            }
            $limpios[] = ['descripcion' => mb_substr($desc, 0, 255), 'cantidad' => $cant, 'unidad' => mb_substr(trim((string) ($it['unidad'] ?? '')), 0, 20), 'importe' => $imp];
        }
        if (count($limpios) < 2) {
            throw new DomainException('Para dividir necesitas al menos 2 productos.');
        }

        $iva = (float) config('facturas.iva', 0.19);
        $r = self::repartir((int) $original->neto, $limpios, $incluyeIva, $modo, $iva);

        $filas = [];
        foreach ($limpios as $k => $it) {
            $filas[] = $it + ['neto' => $r['netos'][$k], 'extra' => false];
        }
        if ($r['resto'] > 0) {
            $filas[] = ['descripcion' => 'Despacho / diferencia (' . mb_substr($original->descripcion, 0, 60) . ')', 'cantidad' => 1.0, 'unidad' => '', 'importe' => 0, 'neto' => $r['resto'], 'extra' => true];
        }

        return DB::transaction(function () use ($carga, $original, $filas, $iva, $userId) {
            $candidatos = $this->cargas->candidatos();
            $alias = $carga->proveedor_rut ? FacturaItemAlias::where('proveedor_rut', $carga->proveedor_rut)->get()->keyBy('descripcion_norm') : collect();
            $pos = (int) $original->linea;

            // Hace espacio: las líneas siguientes se desplazan
            FacturaCargaItem::where('carga_id', $carga->id)->where('linea', '>', $pos)->increment('linea', count($filas) - 1);
            $original->delete();

            foreach ($filas as $k => $f) {
                $norm = Coincidencias::normalizar($f['descripcion']);
                $sug = null;
                if (!$f['extra']) {
                    $sug = isset($alias[$norm])
                        ? ['tipo' => $alias[$norm]->destino, 'id' => (int) $alias[$norm]->item_id, 'score' => 100]
                        : Coincidencias::sugerir($f['descripcion'], null, $candidatos, (float) config('facturas.similitud_minima', 0.55));
                }
                $pre = $sug && $sug['score'] >= 75;
                $neto = max(0, (int) $f['neto']);
                $ivaLinea = (int) round($neto * $iva);

                FacturaCargaItem::create([
                    'carga_id' => $carga->id, 'linea' => $pos + $k, 'codigo' => null, 'descripcion' => $f['descripcion'],
                    'cantidad' => round($f['cantidad'], 3), 'unidad' => $f['unidad'] ?: null,
                    'precio_unitario_neto' => round($neto / max(0.001, $f['cantidad']), 4),
                    'descuento' => 0, 'neto' => $neto, 'iva' => $ivaLinea, 'total' => $neto + $ivaLinea,
                    'destino' => $pre ? $sug['tipo'] : null, 'item_id' => $pre ? $sug['id'] : null,
                    'sugerido_tipo' => $sug['tipo'] ?? null, 'sugerido_id' => $sug['id'] ?? null, 'sugerido_score' => $sug['score'] ?? null,
                ]);
            }

            $this->cargas->log($carga, 'linea_dividida', 'La línea ' . $pos . ' («' . mb_substr($original->descripcion, 0, 80) . '») se dividió en ' . count($filas) . ' productos.', 'info', ['neto_original' => (int) $original->neto], $userId ?: null);

            return count($filas);
        });
    }
}
