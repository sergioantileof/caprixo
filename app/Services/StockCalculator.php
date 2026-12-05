<?php

namespace App\Services;

/**
 * Motor de cálculo de stock. No usa base de datos: recibe arrays (ver StockService::datos())
 * y devuelve ítems, movimientos y saldos. Así se puede probar de forma aislada.
 *
 * Reglas:
 *  - Cada ítem (materia prima o subproducto) tiene una lista de movimientos con signo.
 *  - El saldo parte del ÚLTIMO "conteo inicial" (motivo ajuste_inicial); lo anterior no cuenta.
 *  - Sin conteo inicial el stock queda "sin conteo" (no se inventa un número).
 *  - Entradas: compras_productos, compras de insumos, producción, devoluciones, ajustes (+).
 *  - Salidas: pedido_productos, consumo de ingredientes por receta, uso, mermas, ajustes (-).
 */
class StockCalculator
{
    public const TIPOS_ITEM = [
        'insumo'   => 'Se usa en producción (materia prima / insumo)',
        'reventa'  => 'Reventa (bebidas, etc.)',
        'producto' => 'Producto final',
    ];

    /** Categoría del ítem (materias primas: columna `categoria`; los subproductos sin materia prima son producto final). */
    public const CATEGORIAS_ITEM = [
        'materia prima'  => 'Materia prima',
        'subproducto'    => 'Producto (se revende)',
        'insumo'         => 'Insumo (para la venta)',
        'maquinaria'     => 'Maquinaria',
        'producto final' => 'Producto final',
    ];

    public const MOTIVOS = [
        'compra'         => 'Compra',
        'produccion'     => 'Producción',
        'devolucion'     => 'Devolución',
        'uso'            => 'Uso en producción',
        'merma'          => 'Merma / pérdida',
        'consumo'        => 'Consumo interno',
        'consumo_receta' => 'Consumo por receta (venta)',
        'venta'          => 'Venta',
        'ajuste_inicial' => 'Conteo inicial',
        'ajuste'         => 'Ajuste de inventario',
        'otro'           => 'Otro',
    ];

    public const ESTADOS = [
        'ok'         => 'Stock OK',
        'bajo'       => 'Bajo el mínimo',
        'sin_stock'  => 'Sin stock',
        'sin_conteo' => 'Sin conteo inicial',
    ];

    public static function unidad(string $formato): string
    {
        return match ($formato) {
            'kilo'    => 'kg',
            'unidad'  => 'unid',
            'bolsa'   => 'bolsas',
            'paquete' => 'paquetes',
            default   => $formato,
        };
    }

    /** Lleva la unidad de uso de una receta a la unidad de stock (g → kilo = 0,001). */
    public static function factor(string $formato, string $unidad): float
    {
        return ($formato === 'kilo' && $unidad === 'g') ? 0.001 : 1.0;
    }

    /* ------------------------------------------------------------------ */

    /**
     * @param array $d materias, subproductos, ledger, compras, ventas, recetas (arrays de filas)
     * @return array{items: array, eventos: array}
     */
    public static function construir(array $d): array
    {
        $items = [];
        $spAMp = []; // subproducto_id => clave del ítem de reventa vinculado

        // Último costo de compra por subproducto (neto de la línea / cantidad)
        $ultimoCosto = [];
        foreach ($d['compras'] ?? [] as $c) {
            if (!empty($c['subproducto_id']) && (float) $c['cantidad'] > 0 && (!isset($ultimoCosto[$c['subproducto_id']]) || $c['id'] > $ultimoCosto[$c['subproducto_id']]['id'])) {
                $ultimoCosto[$c['subproducto_id']] = ['id' => $c['id'], 'costo' => (float) $c['neto'] / (float) $c['cantidad']];
            }
        }

        foreach ($d['materias'] ?? [] as $m) {
            $clave = 'mp-' . $m['id'];
            $tipo = ($m['tipo'] ?? 'insumo') === 'reventa' ? 'reventa' : 'insumo';
            $spId = $m['subproducto_id'] ?? null;
            if ($tipo === 'reventa' && $spId) {
                $spAMp[(int) $spId] = $clave;
            }
            $costo = (float) ($m['neto_unidad'] ?? 0);
            if ($tipo === 'reventa' && $spId && isset($ultimoCosto[$spId])) {
                $costo = $ultimoCosto[$spId]['costo'];
            }
            $items[$clave] = [
                'clave'          => $clave,
                'tipo'           => $tipo,
                'categoria'      => isset(self::CATEGORIAS_ITEM[$m['categoria'] ?? '']) ? $m['categoria'] : 'materia prima',
                'id'             => (int) $m['id'],
                'nombre'         => (string) $m['titulo'],
                'detalle'        => trim(ucfirst((string) ($m['empresa'] ?? '')) . ' · ' . ucfirst((string) ($m['categoria'] ?? '')), ' ·'),
                'formato'        => (string) $m['formato'],
                'unidad'         => self::unidad((string) $m['formato']),
                'proveedor'      => $m['proveedor'] ?? null,
                'proveedor_id'   => $m['proveedor_id'] ?? null,
                'subproducto_id' => $spId ? (int) $spId : null,
                'minimo'         => (float) ($m['stock_minimo'] ?? 0),
                'costo'          => $costo,
                'activo'         => (int) ($m['estado_id'] ?? 1) === 1,
            ];
        }

        foreach ($d['subproductos'] ?? [] as $s) {
            if (isset($spAMp[(int) $s['id']])) {
                continue; // ya está representado por su materia prima de reventa
            }
            $clave = 'sp-' . $s['id'];
            $items[$clave] = [
                'clave'          => $clave,
                'tipo'           => 'producto',
                'categoria'      => 'producto final',
                'id'             => (int) $s['id'],
                'nombre'         => ucwords(trim($s['producto'] . ' ' . $s['subtitulo'])),
                'detalle'        => ucwords((string) ($s['categoria'] ?? '')) . ($s['codigo_barra'] ? ' · ' . $s['codigo_barra'] : ''),
                'formato'        => 'unidad',
                'unidad'         => 'unid',
                'proveedor'      => $s['proveedor'] ?? null,
                'proveedor_id'   => null,
                'subproducto_id' => (int) $s['id'],
                'minimo'         => (float) ($s['stock_minimo'] ?? 0),
                'costo'          => $ultimoCosto[$s['id']]['costo'] ?? 0.0,
                'activo'         => (int) ($s['estado_id'] ?? 1) === 1,
            ];
        }

        $claveDe = function ($mp, $sp) use ($items, $spAMp) {
            $clave = $mp ? 'mp-' . $mp : ($sp ? ($spAMp[(int) $sp] ?? 'sp-' . $sp) : null);

            return ($clave && isset($items[$clave])) ? $clave : null;
        };

        $eventos = array_fill_keys(array_keys($items), []);
        $seq = 0;
        $agregar = function (?string $clave, array $e) use (&$eventos, &$seq) {
            if ($clave === null) {
                return;
            }
            $e['seq'] = ++$seq;
            $eventos[$clave][] = $e;
        };

        // 1) Movimientos manuales
        foreach ($d['ledger'] ?? [] as $r) {
            $agregar($claveDe($r['materia_prima_id'] ?? null, $r['subproducto_id'] ?? null), [
                'fecha'     => (string) $r['fecha'],
                'tipo'      => $r['tipo'],
                'origen'    => 'manual',
                'motivo'    => $r['motivo'],
                'cantidad'  => (float) $r['cantidad'],
                'documento' => $r['documento'] ?? null,
                'detalle'   => $r['nota'] ?? null,
                'costo'     => isset($r['costo_unitario']) ? (float) $r['costo_unitario'] : null,
                'id'        => 'M' . $r['id'],
            ]);
        }

        // 2) Compras de productos (compras_productos)
        foreach ($d['compras'] ?? [] as $c) {
            $doc = trim(($c['tipo_documento'] ?? '') . ' ' . ($c['numero_documento'] ?? ''));
            $agregar($claveDe($c['materia_prima_id'] ?? null, $c['subproducto_id'] ?? null), [
                'fecha'     => (string) $c['fecha'],
                'tipo'      => 'entrada',
                'origen'    => 'compra',
                'motivo'    => 'compra',
                'cantidad'  => (float) $c['cantidad'],
                'documento' => $doc !== '' ? $doc : 'Compra #' . ($c['compra_id'] ?? $c['id']),
                'detalle'   => null,
                'costo'     => (float) $c['cantidad'] > 0 ? (float) $c['neto'] / (float) $c['cantidad'] : null,
                'id'        => 'C' . $c['id'],
            ]);
        }

        // 3) Ventas (pedido_productos) y, si hay receta vinculada, consumo de ingredientes
        $recetas = [];
        foreach ($d['recetas'] ?? [] as $r) {
            $recetas[$r['subproducto_id']][$r['receta_id']]['titulo'] = $r['titulo'];
            $recetas[$r['subproducto_id']][$r['receta_id']]['rendimiento'] = max(1, (float) $r['rendimiento']);
            $recetas[$r['subproducto_id']][$r['receta_id']]['lineas'][] = $r;
        }

        foreach ($d['ventas'] ?? [] as $v) {
            $cant = (float) $v['cantidad'];
            $agregar($claveDe(null, $v['subproducto_id']), [
                'fecha'     => (string) $v['fecha'],
                'tipo'      => 'salida',
                'origen'    => 'venta',
                'motivo'    => 'venta',
                'cantidad'  => -$cant,
                'documento' => 'Pedido #' . $v['pedido_id'],
                'detalle'   => null,
                'costo'     => null,
                'id'        => 'V' . $v['id'],
            ]);

            if (isset($recetas[$v['subproducto_id']])) {
                $receta = reset($recetas[$v['subproducto_id']]); // si hubiera más de una, se usa la primera
                foreach ($receta['lineas'] as $i => $l) {
                    $mp = $items['mp-' . $l['materia_prima_id']] ?? null;
                    if (!$mp) {
                        continue;
                    }
                    $consumo = $cant / $receta['rendimiento'] * (float) $l['cantidad'] * self::factor($mp['formato'], (string) $l['unidad']);
                    $agregar($mp['clave'], [
                        'fecha'     => (string) $v['fecha'],
                        'tipo'      => 'salida',
                        'origen'    => 'receta',
                        'motivo'    => 'consumo_receta',
                        'cantidad'  => -$consumo,
                        'documento' => 'Pedido #' . $v['pedido_id'],
                        'detalle'   => 'Receta: ' . $receta['titulo'],
                        'costo'     => null,
                        'id'        => 'R' . $v['id'] . '-' . $i,
                    ]);
                }
            }
        }

        return ['items' => $items, 'eventos' => $eventos];
    }

    /* ------------------------------------------------------------------ */

    /** Ordena los movimientos: por fecha; a igual fecha, el conteo inicial primero. */
    public static function ordenar(array $eventos): array
    {
        usort($eventos, function ($a, $b) {
            return [$a['fecha'], $a['motivo'] === 'ajuste_inicial' ? 0 : 1, $a['seq']]
               <=> [$b['fecha'], $b['motivo'] === 'ajuste_inicial' ? 0 : 1, $b['seq']];
        });

        return $eventos;
    }

    /** Saldo de un ítem. Con $conKardex devuelve además cada movimiento con su saldo. */
    public static function calcularItem(array $eventos, bool $conKardex = false): array
    {
        $eventos = self::ordenar($eventos);

        $conteo = null;
        foreach ($eventos as $i => $e) {
            if ($e['motivo'] === 'ajuste_inicial') {
                $conteo = $i; // el último conteo inicial manda
            }
        }

        $saldo = null;
        $entradas = 0.0;
        $salidas = 0.0;
        $fechaConteo = null;
        $filas = [];

        foreach ($eventos as $i => $e) {
            $anterior = $conteo === null || $i < $conteo;

            if ($conteo !== null && $i === $conteo) {
                $saldo = (float) $e['cantidad'];
                $fechaConteo = $e['fecha'];
            } elseif (!$anterior) {
                $saldo += $e['cantidad'];
                $e['cantidad'] > 0 ? $entradas += $e['cantidad'] : $salidas += -$e['cantidad'];
            }

            if ($conKardex) {
                $filas[] = $e + [
                    'entrada'  => $e['cantidad'] > 0 ? $e['cantidad'] : 0.0,
                    'salida'   => $e['cantidad'] < 0 ? -$e['cantidad'] : 0.0,
                    'saldo'    => $anterior ? null : round($saldo, 3),
                    'anterior' => $anterior,
                ];
            }
        }

        return [
            'inicializado' => $conteo !== null,
            'stock'        => $saldo === null ? null : round($saldo, 3),
            'entradas'     => round($entradas, 3),
            'salidas'      => round($salidas, 3),
            'fecha_conteo' => $fechaConteo,
            'kardex'       => $filas,
        ];
    }

    /** Todos los ítems con su stock, estado y valor. */
    public static function resumen(array $d): array
    {
        ['items' => $items, 'eventos' => $eventos] = self::construir($d);

        $filas = [];
        foreach ($items as $clave => $item) {
            $r = self::calcularItem($eventos[$clave]);
            $stock = $r['stock'];

            $estado = 'ok';
            if (!$r['inicializado']) {
                $estado = 'sin_conteo';
            } elseif ($stock <= 0) {
                $estado = 'sin_stock';
            } elseif ($item['minimo'] > 0 && $stock <= $item['minimo']) {
                $estado = 'bajo';
            }

            $filas[$clave] = $item + [
                'stock'        => $stock,
                'inicializado' => $r['inicializado'],
                'entradas'     => $r['entradas'],
                'salidas'      => $r['salidas'],
                'fecha_conteo' => $r['fecha_conteo'],
                'estado'       => $estado,
                'valor'        => ($stock !== null && $stock > 0) ? round($stock * $item['costo']) : 0,
            ];
        }

        uasort($filas, fn ($a, $b) => strcmp(mb_strtolower($a['nombre']), mb_strtolower($b['nombre'])));

        return $filas;
    }

    /** Kardex de un ítem (más reciente primero). */
    public static function kardex(array $d, string $clave): ?array
    {
        ['items' => $items, 'eventos' => $eventos] = self::construir($d);
        if (!isset($items[$clave])) {
            return null;
        }
        $r = self::calcularItem($eventos[$clave], true);

        return ['item' => $items[$clave]] + $r;
    }

    /**
     * Movimientos de todos los ítems dentro de un rango (más reciente primero).
     * Filtros opcionales: tipo (entrada|salida|ajuste), origen, busqueda (nombre del ítem).
     */
    public static function movimientos(array $d, ?string $desde = null, ?string $hasta = null, ?string $tipo = null, ?string $origen = null, ?string $busqueda = null): array
    {
        ['items' => $items, 'eventos' => $eventos] = self::construir($d);
        $q = $busqueda ? mb_strtolower(trim($busqueda)) : null;
        $filas = [];

        foreach ($eventos as $clave => $lista) {
            $item = $items[$clave];
            if ($q && !str_contains(mb_strtolower($item['nombre']), $q)) {
                continue;
            }
            foreach ($lista as $e) {
                if (($desde && $e['fecha'] < $desde) || ($hasta && $e['fecha'] > $hasta)) {
                    continue;
                }
                if ($tipo && $e['tipo'] !== $tipo) {
                    continue;
                }
                if ($origen && $e['origen'] !== $origen) {
                    continue;
                }
                $filas[] = $e + [
                    'clave'  => $clave,
                    'nombre' => $item['nombre'],
                    'unidad' => $item['unidad'],
                    'costo_item' => $item['costo'],
                ];
            }
        }

        usort($filas, fn ($a, $b) => [$b['fecha'], $b['seq']] <=> [$a['fecha'], $a['seq']]);

        return $filas;
    }

    /**
     * Datos del panel: KPIs, valor de entradas/salidas por día y por mes, top de stock y de consumo.
     * Los movimientos se valorizan con el costo neto del ítem (el de la compra en las entradas, si lo hay).
     */
    public static function panel(array $d, string $desde, string $hasta): array
    {
        $resumen = self::resumen($d);
        $movs = self::movimientos($d, $desde, $hasta);

        $dia = [];
        $mes = [];
        $consumo = [];
        foreach ($movs as $m) {
            if ($m['motivo'] === 'ajuste_inicial') {
                continue;
            }
            $costo = $m['costo'] ?? $m['costo_item'];
            $valor = abs($m['cantidad']) * (float) $costo;
            $campo = $m['cantidad'] >= 0 ? 'entradas' : 'salidas';
            $f = substr($m['fecha'], 0, 10);
            $mm = substr($m['fecha'], 0, 7);
            $dia[$f][$campo] = ($dia[$f][$campo] ?? 0) + $valor;
            $mes[$mm][$campo] = ($mes[$mm][$campo] ?? 0) + $valor;
            if ($campo === 'salidas') {
                $consumo[$m['clave']] = ($consumo[$m['clave']] ?? 0) + $valor;
            }
        }
        ksort($dia);
        ksort($mes);

        $serie = fn (array $datos) => [
            'labels'   => array_keys($datos),
            'entradas' => array_map(fn ($x) => (int) round($x['entradas'] ?? 0), array_values($datos)),
            'salidas'  => array_map(fn ($x) => (int) round($x['salidas'] ?? 0), array_values($datos)),
        ];

        $porTipo = [];
        foreach ($resumen as $r) {
            $porTipo[$r['categoria']] = ($porTipo[$r['categoria']] ?? 0) + $r['valor'];
        }

        $conValor = array_values(array_filter($resumen, fn ($r) => $r['valor'] > 0));
        usort($conValor, fn ($a, $b) => $b['valor'] <=> $a['valor']);
        $topStock = array_slice($conValor, 0, 10);

        arsort($consumo);
        $topConsumo = [];
        foreach (array_slice($consumo, 0, 10, true) as $clave => $valor) {
            $topConsumo[] = ['nombre' => $resumen[$clave]['nombre'], 'valor' => (int) round($valor)];
        }

        $contar = fn (string $estado) => count(array_filter($resumen, fn ($r) => $r['estado'] === $estado));

        return [
            'kpis' => [
                'items'       => count($resumen),
                'valor'       => (int) array_sum(array_column($resumen, 'valor')),
                'bajo'        => $contar('bajo'),
                'sin_stock'   => $contar('sin_stock'),
                'sin_conteo'  => $contar('sin_conteo'),
                'entradas'    => (int) round(array_sum(array_column($dia, 'entradas'))),
                'salidas'     => (int) round(array_sum(array_column($dia, 'salidas'))),
            ],
            'por_dia'      => $serie($dia),
            'por_mes'      => $serie($mes),
            'por_tipo'     => [
                'labels' => array_map(fn ($t) => self::CATEGORIAS_ITEM[$t] ?? $t, array_keys($porTipo)),
                'valor'  => array_map('intval', array_values($porTipo)),
            ],
            'top_stock'    => array_map(fn ($r) => ['nombre' => $r['nombre'], 'valor' => (int) $r['valor']], $topStock),
            'top_consumo'  => $topConsumo,
            'alertas'      => array_values(array_filter($resumen, fn ($r) => in_array($r['estado'], ['bajo', 'sin_stock'], true) && $r['activo'])),
        ];
    }
}
