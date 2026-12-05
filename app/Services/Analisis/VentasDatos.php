<?php

namespace App\Services\Analisis;

use App\Services\StockService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Arma, a pedido del usuario, el conjunto de datos de ventas de un período con los filtros elegidos:
 *  - detalle: una fila por producto vendido en cada pedido (para Excel / JSON)
 *  - resumen: datos agregados por producto y día de la semana + stock (es lo que se envía a Claude)
 */
class VentasDatos
{
    public const DIAS = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo'];

    public const ORIGENES = [
        'propia'        => 'Fabricación propia',
        'reventa'       => 'Reventa (otros fabricantes)',
        'sin_clasificar' => 'Sin clasificar',
    ];

    /** Normaliza los filtros que llegan del formulario o de la URL. */
    public static function filtros(array $in = []): array
    {
        $ids = fn ($v) => array_values(array_unique(array_filter(array_map('intval', (array) $v))));
        $fecha = function ($v, \DateTimeInterface $defecto) {
            try {
                return $v ? Carbon::parse((string) $v)->toDateString() : Carbon::instance($defecto)->toDateString();
            } catch (\Throwable) {
                return $defecto->toDateString();
            }
        };

        $desde = $fecha($in['desde'] ?? null, now()->subDays(89));
        $hasta = $fecha($in['hasta'] ?? null, now());
        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        return [
            'desde'          => $desde,
            'hasta'          => $hasta,
            'categorias'     => $ids($in['categorias'] ?? []),
            'productos'      => $ids($in['productos'] ?? []),
            'proveedores'    => $ids($in['proveedores'] ?? []),
            'materias'       => $ids($in['materias'] ?? []),
            'origen'         => in_array($in['origen'] ?? '', ['propia', 'reventa'], true) ? $in['origen'] : '',
            'estados'        => $ids($in['estados'] ?? []) ?: array_map('intval', config('stock.ventas_estados', [5, 6, 7, 8])),
            'tipo_entrega'   => trim((string) ($in['tipo_entrega'] ?? '')),
            'dias_cobertura' => max(1, min(60, (int) ($in['dias_cobertura'] ?? config('analisis.dias_cobertura', 7)))),
            'notas'          => mb_substr(trim((string) ($in['notas'] ?? '')), 0, 600),
        ];
    }

    /** Subproductos que cumplen los filtros de proveedor y/o materia prima (null = sin restricción). */
    private static function subproductosPorOrigen(array $f): ?array
    {
        $conjuntos = [];

        if ($f['materias']) {
            $ids = [];
            if (Schema::hasColumn('recetas', 'subproducto_id')) {
                $ids = DB::table('recetas as r')->join('receta_ingredientes as ri', 'ri.receta_id', '=', 'r.id')
                    ->whereIn('ri.materia_prima_id', $f['materias'])->whereNotNull('r.subproducto_id')->pluck('r.subproducto_id')->all();
            }
            $ids = array_merge($ids, DB::table('materia_primas')->whereIn('id', $f['materias'])->whereNotNull('subproducto_id')->pluck('subproducto_id')->all());
            $conjuntos[] = array_map('intval', $ids);
        }

        if ($f['proveedores']) {
            $ids = [];
            if (Schema::hasColumn('subproductos', 'proveedor_id')) {
                $ids = DB::table('subproductos')->whereIn('proveedor_id', $f['proveedores'])->pluck('id')->all();
            }
            $ids = array_merge($ids, DB::table('materia_primas')->whereIn('proveedor_id', $f['proveedores'])->whereNotNull('subproducto_id')->pluck('subproducto_id')->all());
            if (Schema::hasColumn('recetas', 'subproducto_id')) {
                $ids = array_merge($ids, DB::table('recetas as r')->join('receta_ingredientes as ri', 'ri.receta_id', '=', 'r.id')
                    ->join('materia_primas as m', 'm.id', '=', 'ri.materia_prima_id')
                    ->whereIn('m.proveedor_id', $f['proveedores'])->whereNotNull('r.subproducto_id')->pluck('r.subproducto_id')->all());
            }
            $conjuntos[] = array_map('intval', $ids);
        }

        if (!$conjuntos) {
            return null;
        }
        $r = array_shift($conjuntos);
        foreach ($conjuntos as $c) {
            $r = array_intersect($r, $c);
        }

        return array_values(array_unique($r));
    }

    /** Consulta base: una fila por línea de pedido que cumple los filtros. */
    public static function consulta(array $f)
    {
        $q = DB::table('pedido_productos as pp')
            ->join('pedido_encabezados as e', 'e.id', '=', 'pp.pedido_id')
            ->join('subproductos as s', 's.id', '=', 'pp.subproducto_id')
            ->join('productos as p', 'p.id', '=', 's.producto_id')
            ->join('subcategorias as sc', 'sc.id', '=', 'p.subcategoria_id')
            ->join('categorias as c', 'c.id', '=', 'sc.categoria_id')
            ->whereBetween('e.created_at', [$f['desde'] . ' 00:00:00', $f['hasta'] . ' 23:59:59'])
            ->whereIn('e.estado_id', $f['estados']);

        if ($f['categorias']) {
            $q->whereIn('c.id', $f['categorias']);
        }
        if ($f['productos']) {
            $q->whereIn('p.id', $f['productos']);
        }
        if ($f['tipo_entrega'] !== '') {
            $q->where('e.tipo_entrega', $f['tipo_entrega']);
        }
        if (($ids = self::subproductosPorOrigen($f)) !== null) {
            $ids ? $q->whereIn('s.id', $ids) : $q->whereRaw('1 = 0');
        }

        return $q;
    }

    /** Cantidad de líneas, pedidos y unidades (para la vista previa del formulario). */
    public static function vistaPrevia(array $f): array
    {
        if ($f['origen'] !== '') {
            // El origen (propia / reventa) se determina en PHP, así que se calcula con el armado completo
            $d = self::construir($f);

            return ['lineas' => count($d['detalle']), 'pedidos' => $d['resumen']['totales']['pedidos'], 'unidades' => (int) round($d['resumen']['totales']['unidades']), 'ingresos' => $d['resumen']['totales']['ingresos']];
        }

        $r = self::consulta($f)->selectRaw('COUNT(*) as lineas, COUNT(DISTINCT pp.pedido_id) as pedidos, COALESCE(SUM(pp.cantidad),0) as unidades, COALESCE(SUM(pp.total),0) as ingresos')->first();

        return ['lineas' => (int) $r->lineas, 'pedidos' => (int) $r->pedidos, 'unidades' => (int) $r->unidades, 'ingresos' => (int) $r->ingresos];
    }

    /**
     * @return array{resumen:array,detalle:array<int,array>}
     */
    public static function construir(array $f): array
    {
        $tieneProv = Schema::hasColumn('subproductos', 'proveedor_id');

        $q = self::consulta($f)
            ->when($tieneProv, fn ($q) => $q->leftJoin('proveedores as v', 'v.id', '=', 's.proveedor_id'))
            ->orderBy('e.created_at')->orderBy('pp.id')
            ->select('pp.id', 'pp.pedido_id', 'pp.subproducto_id', 'pp.cantidad', 'pp.subtotal', 'pp.descuento', 'pp.total',
                'e.created_at as fecha', 'e.tipo_entrega', 'e.medio_pago',
                'p.titulo as producto', 's.subtitulo', 'c.titulo as categoria',
                $tieneProv ? 'v.titulo as proveedor_sp' : DB::raw('NULL as proveedor_sp'));
        $filas = $q->get();

        // --- Clasificación por subproducto: stock, receta y origen -----------------------------
        $stockPorSp = [];
        foreach (StockService::resumen() as $item) {
            if (!empty($item['subproducto_id'])) {
                $stockPorSp[(int) $item['subproducto_id']] = $item;
            }
        }
        $recetas = self::recetas(array_values(array_unique($filas->pluck('subproducto_id')->map(fn ($x) => (int) $x)->all())), $stockPorSp);

        $provSp = [];
        foreach ($filas as $r) {
            if ($r->proveedor_sp) {
                $provSp[(int) $r->subproducto_id] = $r->proveedor_sp;
            }
        }
        $memo = [];
        $origenDe = function (int $sp) use ($stockPorSp, $recetas, $provSp, &$memo) {
            return $memo[$sp] ??= match (true) {
                ($stockPorSp[$sp]['tipo'] ?? '') === 'reventa' => 'reventa',
                isset($recetas[$sp]) => 'propia',
                isset($provSp[$sp]) => 'reventa',
                default => 'sin_clasificar',
            };
        };

        // --- Calendario del período ----------------------------------------------------------
        $d = Carbon::parse($f['desde'])->startOfDay();
        $h = Carbon::parse($f['hasta'])->startOfDay();
        $dias = (int) $d->diffInDays($h) + 1;
        $conteoDias = array_fill(1, 7, 0);
        for ($c = $d->copy(); $c <= $h; $c = $c->addDay()) {
            $conteoDias[$c->dayOfWeekIso]++;
        }

        // --- Agregación ----------------------------------------------------------------------
        $detalle = [];
        $prod = [];
        $porDia = array_fill(1, 7, ['unidades' => 0.0, 'ingresos' => 0, 'pedidos' => []]);
        $pedidos = [];
        $diasConVenta = [];

        foreach ($filas as $r) {
            $sp = (int) $r->subproducto_id;
            $fecha = Carbon::parse($r->fecha);
            $w = $fecha->dayOfWeekIso;
            $origen = $origenDe($sp);
            $item = $stockPorSp[$sp] ?? null;
            $nombre = ucwords(trim($r->producto . ' ' . $r->subtitulo));
            $proveedor = ($item['proveedor'] ?? null) ?: $r->proveedor_sp;
            $cant = (float) $r->cantidad;

            if ($f['origen'] !== '' && $origen !== $f['origen']) {
                continue;
            }

            $detalle[] = [
                'fecha'        => $fecha->format('Y-m-d H:i'),
                'dia_semana'   => ucfirst(self::DIAS[$w]),
                'pedido'       => (int) $r->pedido_id,
                'producto'     => $nombre,
                'categoria'    => $r->categoria,
                'origen'       => self::ORIGENES[$origen],
                'proveedor'    => $proveedor,
                'cantidad'     => $cant,
                'subtotal'     => (int) $r->subtotal,
                'descuento'    => (int) $r->descuento,
                'total'        => (int) $r->total,
                'tipo_entrega' => $r->tipo_entrega,
                'medio_pago'   => $r->medio_pago,
            ];

            $prod[$sp] ??= [
                'id' => $sp, 'nombre' => $nombre, 'categoria' => ucfirst((string) $r->categoria), 'origen' => $origen, 'proveedor' => $proveedor,
                'unidades' => 0.0, 'ingresos' => 0, 'pedidos' => [], 'dias' => array_fill(1, 7, 0.0),
            ];
            $prod[$sp]['unidades'] += $cant;
            $prod[$sp]['ingresos'] += (int) $r->total;
            $prod[$sp]['pedidos'][(int) $r->pedido_id] = true;
            $prod[$sp]['dias'][$w] += $cant;

            $porDia[$w]['unidades'] += $cant;
            $porDia[$w]['ingresos'] += (int) $r->total;
            $porDia[$w]['pedidos'][(int) $r->pedido_id] = true;
            $pedidos[(int) $r->pedido_id] = true;
            $diasConVenta[$fecha->toDateString()] = true;
        }

        // --- Ranking, clase ABC y cálculos preliminares --------------------------------------
        uasort($prod, fn ($a, $b) => $b['unidades'] <=> $a['unidades']);
        $totalUnid = max(0.0001, array_sum(array_column($prod, 'unidades')));
        $acum = 0.0;
        $margen = 1 + ((float) config('analisis.margen_produccion', 10)) / 100;
        $top = (int) config('analisis.top', 40);
        $lista = [];
        $otros = ['productos' => 0, 'unidades' => 0.0, 'ingresos' => 0];
        $n = 0;

        foreach ($prod as $sp => $p) {
            $antes = $acum;
            $acum += $p['unidades'];
            $clase = $antes / $totalUnid < 0.80 ? 'A' : ($antes / $totalUnid < 0.95 ? 'B' : 'C');

            if (++$n > $top) {
                $otros['productos']++;
                $otros['unidades'] += $p['unidades'];
                $otros['ingresos'] += $p['ingresos'];
                continue;
            }

            $porDiaSemana = [];
            $mejor = null;
            foreach (self::DIAS as $w => $nombre) {
                $prom = $conteoDias[$w] > 0 ? $p['dias'][$w] / $conteoDias[$w] : 0.0;
                $porDiaSemana[$nombre] = ['unidades' => round($p['dias'][$w], 2), 'promedio_por_dia' => round($prom, 2)];
                if ($mejor === null || $prom > $mejor['prom']) {
                    $mejor = ['dia' => $nombre, 'prom' => $prom];
                }
            }

            $demanda = $p['unidades'] / $dias;
            $item = $stockPorSp[$sp] ?? null;
            $stock = $item['stock'] ?? null;
            $minimo = (float) ($item['minimo'] ?? 0);

            $calculo = ['demanda_diaria_promedio' => round($demanda, 2)];
            if ($p['origen'] === 'propia') {
                $calculo['produccion_base_por_dia'] = array_map(fn ($x) => (int) ceil($x['promedio_por_dia'] * $margen), $porDiaSemana);
            } else {
                $calculo['dias_cobertura_objetivo'] = $f['dias_cobertura'];
                $calculo['reposicion_sugerida'] = $stock === null ? null
                    : (int) max(0, ceil($demanda * $f['dias_cobertura'] + $minimo - (float) $stock));
            }

            $lista[] = [
                'id'                => $sp,
                'nombre'            => $p['nombre'],
                'categoria'         => $p['categoria'],
                'origen'            => self::ORIGENES[$p['origen']],
                'proveedor'         => $p['proveedor'],
                'unidades'          => round($p['unidades'], 2),
                'ingresos'          => $p['ingresos'],
                'pedidos'           => count($p['pedidos']),
                'participacion_pct' => round($p['unidades'] / $totalUnid * 100, 1),
                'clase_abc'         => $clase,
                'dia_mas_vendido'   => $mejor && $mejor['prom'] > 0 ? $mejor['dia'] : null,
                'por_dia_semana'    => $porDiaSemana,
                'stock'             => $item ? [
                    'actual'        => $stock,
                    'minimo'        => $minimo,
                    'unidad'        => $item['unidad'] ?? 'unid',
                    'estado'        => $item['estado'] ?? null,
                    'cobertura_dias' => ($stock !== null && $demanda > 0) ? round((float) $stock / $demanda, 1) : null,
                ] : null,
                'receta'            => $recetas[$sp] ?? null,
                'calculo_preliminar' => $calculo,
            ];
        }

        $diasSemana = [];
        foreach (self::DIAS as $w => $nombre) {
            $diasSemana[] = [
                'dia'                   => $nombre,
                'veces_en_periodo'      => $conteoDias[$w],
                'unidades'              => round($porDia[$w]['unidades'], 2),
                'ingresos'              => $porDia[$w]['ingresos'],
                'pedidos'               => count($porDia[$w]['pedidos']),
                'promedio_unidades_por_dia' => $conteoDias[$w] ? round($porDia[$w]['unidades'] / $conteoDias[$w], 2) : 0,
            ];
        }

        $resumen = [
            'periodo' => ['desde' => $f['desde'], 'hasta' => $f['hasta'], 'dias' => $dias, 'dias_con_ventas' => count($diasConVenta), 'repeticiones_por_dia_semana' => array_combine(array_values(self::DIAS), array_values($conteoDias))],
            'filtros' => self::describir($f),
            'totales' => [
                'pedidos' => count($pedidos), 'unidades' => round(array_sum(array_column($prod, 'unidades')), 2),
                'ingresos' => (int) array_sum(array_column($prod, 'ingresos')), 'productos_distintos' => count($prod),
            ],
            'ventas_por_dia_semana' => $diasSemana,
            'productos' => $lista,
            'otros_productos_no_detallados' => $otros['productos'] ? ['productos' => $otros['productos'], 'unidades' => round($otros['unidades'], 2), 'ingresos' => $otros['ingresos']] : null,
            'parametros' => ['margen_produccion_pct' => (float) config('analisis.margen_produccion', 10), 'dias_cobertura' => $f['dias_cobertura']],
            'notas_del_usuario' => $f['notas'] ?: null,
        ];

        return ['resumen' => $resumen, 'detalle' => $detalle];
    }

    /** Receta (rendimiento e ingredientes con su stock) por subproducto fabricado. */
    private static function recetas(array $subIds, array $stockPorSp): array
    {
        if (!$subIds || !Schema::hasColumn('recetas', 'subproducto_id')) {
            return [];
        }
        $rows = DB::table('recetas as r')
            ->join('receta_ingredientes as ri', 'ri.receta_id', '=', 'r.id')
            ->join('materia_primas as m', 'm.id', '=', 'ri.materia_prima_id')
            ->whereIn('r.subproducto_id', $subIds)
            ->orderBy('r.id')->orderBy('ri.orden')
            ->get(['r.id as receta_id', 'r.subproducto_id', 'r.titulo', 'r.rendimiento', 'r.unidad_rendimiento', 'ri.cantidad', 'ri.unidad', 'm.id as mp_id', 'm.titulo as mp']);

        $stockMp = [];
        foreach (StockService::resumen() as $k => $i) {
            if (str_starts_with($k, 'mp-')) {
                $stockMp[(int) $i['id']] = $i;
            }
        }

        $out = [];
        foreach ($rows as $r) {
            $sp = (int) $r->subproducto_id;
            if (isset($out[$sp]) && $out[$sp]['_id'] !== $r->receta_id) {
                continue; // si hubiera más de una receta se usa la primera
            }
            $out[$sp] ??= ['_id' => $r->receta_id, 'receta' => $r->titulo, 'rinde' => (float) $r->rendimiento, 'unidad_rinde' => $r->unidad_rendimiento, 'ingredientes' => []];
            if (count($out[$sp]['ingredientes']) < 12) {
                $s = $stockMp[(int) $r->mp_id] ?? null;
                $out[$sp]['ingredientes'][] = [
                    'materia_prima' => $r->mp, 'cantidad' => (float) $r->cantidad, 'unidad' => $r->unidad,
                    'stock_actual' => $s['stock'] ?? null, 'unidad_stock' => $s['unidad'] ?? null,
                ];
            }
        }
        foreach ($out as &$o) {
            unset($o['_id']);
        }

        return $out;
    }

    /** Descripción legible de los filtros (para Claude, el Excel y el PDF). */
    public static function describir(array $f): array
    {
        $nombres = fn (string $tabla, array $ids, string $col = 'titulo') => $ids ? DB::table($tabla)->whereIn('id', $ids)->orderBy($col)->pluck($col)->all() : [];

        return array_filter([
            'periodo'      => $f['desde'] . ' a ' . $f['hasta'],
            'categorías'   => $nombres('categorias', $f['categorias']),
            'productos'    => $nombres('productos', $f['productos']),
            'proveedores'  => $nombres('proveedores', $f['proveedores']),
            'materias primas' => $nombres('materia_primas', $f['materias']),
            'origen'       => $f['origen'] ? self::ORIGENES[$f['origen']] : null,
            'tipo de entrega' => $f['tipo_entrega'] ?: null,
            'estados de pedido' => $nombres('estados', $f['estados']),
        ], fn ($v) => $v !== null && $v !== []);
    }

    /** Opciones para los selectores del formulario. */
    public static function opciones(): array
    {
        return [
            'categorias'  => DB::table('categorias')->orderBy('titulo')->get(['id', 'titulo']),
            'productos'   => DB::table('productos')->orderBy('titulo')->get(['id', 'titulo']),
            'proveedores' => DB::table('proveedores')->orderBy('titulo')->get(['id', 'titulo']),
            'materias'    => DB::table('materia_primas')->orderBy('titulo')->get(['id', 'titulo']),
            'estados'     => DB::table('estados')->orderBy('id')->get(['id', 'titulo']),
            'entregas'    => DB::table('pedido_encabezados')->whereNotNull('tipo_entrega')->distinct()->orderBy('tipo_entrega')->pluck('tipo_entrega'),
        ];
    }
}