<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Consultas del reporte de ventas.
 * Usa solo SQL estándar (DATE, EXTRACT, SUM...) para funcionar igual en PostgreSQL y MySQL.
 */
class ReporteVentasService
{
    /** Grupos de estados del pedido (ids de la tabla estados). */
    public const ESTADOS = [
        'confirmadas' => ['etiqueta' => 'Ventas confirmadas (pagado → entregado)', 'ids' => [5, 6, 7, 8]],
        'pagado'      => ['etiqueta' => 'Pagado',               'ids' => [8]],
        'proceso'     => ['etiqueta' => 'En proceso',           'ids' => [5]],
        'despacho'    => ['etiqueta' => 'En despacho',          'ids' => [6]],
        'entregado'   => ['etiqueta' => 'Entregado',            'ids' => [7]],
        'pendiente'   => ['etiqueta' => 'Pendiente de pago',    'ids' => [3]],
        'fallidos'    => ['etiqueta' => 'Rechazado / anulado',  'ids' => [9, 10]],
        'todos'       => ['etiqueta' => 'Todos los estados',    'ids' => []],
    ];

    public const MEDIOS_PAGO = [
        'webpay'        => 'Webpay',
        'transferencia' => 'Transferencia',
        'efectivo'      => 'Efectivo',
        'debito'        => 'Débito',
        'credito'       => 'Crédito',
    ];

    public const TIPOS_ENTREGA = [
        'domicilio'  => 'Domicilio',
        'retiro'     => 'Retiro en tienda',
        'presencial' => 'Presencial',
    ];

    public const MESES = ['', 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    public const TOP_POR_CATEGORIA = 5;

    public static function etiquetaMedioPago(string $medio): string
    {
        return self::MEDIOS_PAGO[$medio] ?? ucfirst($medio);
    }

    public static function etiquetaTipoEntrega(string $tipo): string
    {
        return self::TIPOS_ENTREGA[$tipo] ?? ucfirst($tipo);
    }

    public static function etiquetaPeriodo(string $periodo): string
    {
        [$anio, $mes] = explode('-', $periodo);

        return self::MESES[(int) $mes] . ' ' . $anio;
    }

    public static function generar(Carbon $desde, Carbon $hasta, string $estado = 'confirmadas', string $medioPago = '', string $tipoEntrega = ''): array
    {
        $inicio = $desde->copy()->startOfDay()->toDateTimeString();
        $fin = $hasta->copy()->endOfDay()->toDateTimeString();
        $ids = self::ESTADOS[$estado]['ids'] ?? self::ESTADOS['confirmadas']['ids'];

        $filtrar = fn ($q) => $q
            ->whereBetween('e.created_at', [$inicio, $fin])
            ->when($ids, fn ($q) => $q->whereIn('e.estado_id', $ids))
            ->when($medioPago !== '', fn ($q) => $q->where('e.medio_pago', $medioPago))
            ->when($tipoEntrega !== '', fn ($q) => $q->where('e.tipo_entrega', $tipoEntrega));

        $encabezados = fn () => $filtrar(DB::table('pedido_encabezados as e'));

        $sumas = 'COUNT(*) as pedidos, COALESCE(SUM(e.cantidad),0) as unidades, COALESCE(SUM(e.descuento),0) as descuento, COALESCE(SUM(e.total),0) as total';

        /* ---------- totales ---------- */
        $t = $encabezados()->selectRaw($sumas . ', COALESCE(SUM(e.subtotal),0) as subtotal')->first();

        /* ---------- por día ---------- */
        $porDia = $encabezados()
            ->selectRaw('DATE(e.created_at) as fecha, ' . $sumas)
            ->groupByRaw('DATE(e.created_at)')
            ->orderByRaw('DATE(e.created_at)')
            ->get()
            ->map(fn ($r) => [
                'fecha'    => (string) $r->fecha,
                'etiqueta' => Carbon::parse($r->fecha)->format('d-m-Y'),
                'pedidos'  => (int) $r->pedidos,
                'unidades' => (int) $r->unidades,
                'descuento' => (int) $r->descuento,
                'total'    => (int) $r->total,
            ])->all();

        /* ---------- por período año-mes ---------- */
        $porMes = [];
        $anterior = null;
        $filasMes = $encabezados()
            ->selectRaw('EXTRACT(YEAR FROM e.created_at) as anio, EXTRACT(MONTH FROM e.created_at) as mes, ' . $sumas)
            ->groupByRaw('EXTRACT(YEAR FROM e.created_at), EXTRACT(MONTH FROM e.created_at)')
            ->orderByRaw('EXTRACT(YEAR FROM e.created_at), EXTRACT(MONTH FROM e.created_at)')
            ->get();

        foreach ($filasMes as $r) {
            $periodo = sprintf('%04d-%02d', (int) $r->anio, (int) $r->mes);
            $total = (int) $r->total;
            $porMes[] = [
                'periodo'   => $periodo,
                'etiqueta'  => self::etiquetaPeriodo($periodo),
                'pedidos'   => (int) $r->pedidos,
                'unidades'  => (int) $r->unidades,
                'descuento' => (int) $r->descuento,
                'total'     => $total,
                'variacion' => ($anterior !== null && $anterior > 0) ? round(($total - $anterior) / $anterior * 100, 1) : null,
            ];
            $anterior = $total;
        }

        /* ---------- por medio de pago y tipo de entrega ---------- */
        $totalGeneral = max((int) $t->total, 1);

        $agrupar = function (string $columna, callable $etiqueta) use ($encabezados, $sumas, $totalGeneral) {
            return $encabezados()
                ->selectRaw("e.$columna as clave, " . $sumas)
                ->groupBy("e.$columna")
                ->orderByRaw('SUM(e.total) DESC')
                ->get()
                ->map(fn ($r) => [
                    'clave'      => (string) $r->clave,
                    'etiqueta'   => $etiqueta((string) $r->clave),
                    'pedidos'    => (int) $r->pedidos,
                    'unidades'   => (int) $r->unidades,
                    'total'      => (int) $r->total,
                    'porcentaje' => round((int) $r->total / $totalGeneral * 100, 1),
                ])->all();
        };

        $porMedioPago = $agrupar('medio_pago', fn ($c) => self::etiquetaMedioPago($c));
        $porTipoEntrega = $agrupar('tipo_entrega', fn ($c) => self::etiquetaTipoEntrega($c));

        /* ---------- productos (con categoría y mes) ---------- */
        $filas = $filtrar(
            DB::table('pedido_productos as pp')
                ->join('pedido_encabezados as e', 'e.id', '=', 'pp.pedido_id')
                ->join('subproductos as s', 's.id', '=', 'pp.subproducto_id')
                ->join('productos as p', 'p.id', '=', 's.producto_id')
                ->join('subcategorias as sc', 'sc.id', '=', 'p.subcategoria_id')
                ->join('categorias as c', 'c.id', '=', 'sc.categoria_id')
        )
            ->selectRaw('s.id as subproducto_id, p.titulo as producto, s.subtitulo, c.id as categoria_id, c.titulo as categoria, sc.titulo as subcategoria, '
                . 'EXTRACT(YEAR FROM e.created_at) as anio, EXTRACT(MONTH FROM e.created_at) as mes, '
                . 'SUM(pp.cantidad) as unidades, SUM(pp.total) as total')
            ->groupByRaw('s.id, p.titulo, s.subtitulo, c.id, c.titulo, sc.titulo, EXTRACT(YEAR FROM e.created_at), EXTRACT(MONTH FROM e.created_at)')
            ->get();

        $productos = $filas->groupBy('subproducto_id')->map(function ($grupo) {
            $f = $grupo->first();

            return [
                'id'           => (int) $f->subproducto_id,
                'nombre'       => TextosService::generaTitulo(null, null, $f->producto, $f->subtitulo),
                'categoria_id' => (int) $f->categoria_id,
                'categoria'    => $f->categoria,
                'subcategoria' => $f->subcategoria,
                'unidades'     => (int) $grupo->sum('unidades'),
                'total'        => (int) $grupo->sum('total'),
                'meses'        => $grupo->mapWithKeys(fn ($r) => [
                    sprintf('%04d-%02d', (int) $r->anio, (int) $r->mes) => (int) $r->unidades,
                ])->all(),
            ];
        })->values();

        $totalProductos = max((int) $productos->sum('total'), 1);

        /* ---------- resumen por categoría ---------- */
        $categorias = $productos->groupBy('categoria_id')->map(function ($grupo) use ($totalProductos) {
            return [
                'id'         => $grupo->first()['categoria_id'],
                'nombre'     => $grupo->first()['categoria'],
                'productos'  => $grupo->count(),
                'unidades'   => $grupo->sum('unidades'),
                'total'      => $grupo->sum('total'),
                'porcentaje' => round($grupo->sum('total') / $totalProductos * 100, 1),
            ];
        })->sortByDesc('total')->values();

        return [
            'totales' => [
                'pedidos'         => (int) $t->pedidos,
                'unidades'        => (int) $t->unidades,
                'subtotal'        => (int) $t->subtotal,
                'descuento'       => (int) $t->descuento,
                'total'           => (int) $t->total,
                'ticket_promedio' => $t->pedidos > 0 ? (int) round($t->total / $t->pedidos) : 0,
                'dias_con_ventas' => count($porDia),
                'promedio_diario' => count($porDia) > 0 ? (int) round($t->total / count($porDia)) : 0,
            ],
            'por_dia'         => $porDia,
            'por_mes'         => $porMes,
            'por_medio_pago'  => $porMedioPago,
            'por_tipo_entrega' => $porTipoEntrega,
            'productos'       => $productos,
            'total_productos' => $totalProductos,
            'categorias'      => $categorias,
        ];
    }

    /** Los N productos más vendidos de cada categoría. */
    public static function topPorCategoria($productos, $categorias, string $orden = 'unidades', int $limite = self::TOP_POR_CATEGORIA): array
    {
        $orden = $orden === 'total' ? 'total' : 'unidades';
        $porCategoria = $productos->groupBy('categoria_id');

        return $categorias->map(fn ($c) => [
            'categoria' => $c,
            'productos' => $porCategoria->get($c['id'], collect())->sortByDesc($orden)->take($limite)->values()->all(),
        ])->all();
    }

    /** Valores distintos usados en la base (por si hay medios de pago o entregas nuevos). */
    public static function opciones(string $columna): array
    {
        return DB::table('pedido_encabezados')->whereNotNull($columna)->distinct()->orderBy($columna)->pluck($columna)->all();
    }
}
