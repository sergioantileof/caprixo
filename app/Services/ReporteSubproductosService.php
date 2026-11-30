<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Ventas por subproducto (con filtro de proveedor).
 * Solo SQL estándar: funciona igual en PostgreSQL y MySQL.
 */
class ReporteSubproductosService
{
    /** Grupos de estados del pedido (ids de la tabla estados). */
    public const ESTADOS = [
        'confirmadas' => ['etiqueta' => 'Ventas confirmadas (en proceso → entregado)', 'ids' => [5, 6, 7, 8]],
        'pagado'      => ['etiqueta' => 'Pagado',              'ids' => [8]],
        'entregado'   => ['etiqueta' => 'Entregado',           'ids' => [7]],
        'pendiente'   => ['etiqueta' => 'Pendiente de pago',   'ids' => [3]],
        'fallidos'    => ['etiqueta' => 'Rechazado / anulado', 'ids' => [9, 10]],
        'todos'       => ['etiqueta' => 'Todos los estados',   'ids' => []],
    ];

    public const ORDENES = [
        'monto'    => 'Monto vendido',
        'cantidad' => 'Cantidad vendida',
        'nombre'   => 'Nombre',
    ];

    /**
     * @param string $proveedor '' = todos | 'sin' = sin proveedor | id del proveedor
     * @return array{filas: Collection, totales: array, proveedores: Collection}
     */
    public static function generar(
        Carbon $desde,
        Carbon $hasta,
        string $proveedor = '',
        string $estado = 'confirmadas',
        string $busqueda = '',
        string $orden = 'monto',
        bool $sinVentas = true
    ): array {
        $inicio = $desde->copy()->startOfDay()->toDateTimeString();
        $fin = $hasta->copy()->endOfDay()->toDateTimeString();
        $ids = self::ESTADOS[$estado]['ids'] ?? self::ESTADOS['confirmadas']['ids'];

        // Ventas por subproducto dentro del rango (la fecha y el estado son los del pedido).
        $ventas = DB::table('pedido_productos as pp')
            ->join('pedido_encabezados as e', 'e.id', '=', 'pp.pedido_id')
            ->whereBetween('e.created_at', [$inicio, $fin])
            ->when($ids, fn ($q) => $q->whereIn('e.estado_id', $ids))
            ->groupBy('pp.subproducto_id')
            ->selectRaw('pp.subproducto_id, SUM(pp.cantidad) as cantidad, SUM(pp.total) as monto, COUNT(DISTINCT pp.pedido_id) as pedidos');

        $termino = mb_strtolower(trim($busqueda));

        $filas = DB::table('subproductos as s')
            ->join('productos as p', 'p.id', '=', 's.producto_id')
            ->join('subcategorias as sc', 'sc.id', '=', 'p.subcategoria_id')
            ->join('categorias as c', 'c.id', '=', 'sc.categoria_id')
            ->leftJoin('proveedores as v', 'v.id', '=', 's.proveedor_id')
            ->leftJoinSub($ventas, 'x', 'x.subproducto_id', '=', 's.id')
            ->when($proveedor === 'sin', fn ($q) => $q->whereNull('s.proveedor_id'))
            ->when(ctype_digit($proveedor), fn ($q) => $q->where('s.proveedor_id', (int) $proveedor))
            ->when($termino !== '', function ($q) use ($termino) {
                $like = '%' . $termino . '%';
                $q->where(fn ($w) => $w
                    ->whereRaw('LOWER(s.subtitulo) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(p.titulo) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(s.codigo_barra) LIKE ?', [$like]));
            })
            ->when(!$sinVentas, fn ($q) => $q->whereRaw('COALESCE(x.cantidad, 0) > 0'))
            ->selectRaw('s.id, s.subtitulo, s.codigo_barra, s.precio, s.precio_compra_neto, s.estado_id, s.proveedor_id,
                p.titulo as producto, sc.titulo as subcategoria, c.titulo as categoria,
                v.titulo as proveedor,
                COALESCE(x.cantidad, 0) as cantidad, COALESCE(x.monto, 0) as monto, COALESCE(x.pedidos, 0) as pedidos')
            ->get()
            ->map(fn ($f) => [
                'id'           => (int) $f->id,
                'nombre'       => ucwords($f->producto . ' ' . $f->subtitulo),
                'codigo_barra' => (string) $f->codigo_barra,
                'categoria'    => ucwords($f->categoria),
                'subcategoria' => ucwords($f->subcategoria),
                'proveedor_id' => $f->proveedor_id ? (int) $f->proveedor_id : null,
                'proveedor'    => $f->proveedor ? ucwords($f->proveedor) : 'Sin proveedor',
                'precio'       => (int) $f->precio,
                'precio_compra_neto' => $f->precio_compra_neto !== null ? (float) $f->precio_compra_neto : null,
                /** Costo de lo vendido = precio compra neto × cantidad vendida (null si no hay precio de compra). */
                'costo_total'  => $f->precio_compra_neto !== null ? round((float) $f->precio_compra_neto * (int) $f->cantidad, 2) : null,
                'activo'       => (int) $f->estado_id === 1,
                'cantidad'     => (int) $f->cantidad,
                'pedidos'      => (int) $f->pedidos,
                'monto'        => (int) $f->monto,
            ]);

        $filas = (match ($orden) {
            'cantidad' => $filas->sortBy([['cantidad', 'desc'], ['nombre', 'asc']]),
            'nombre'   => $filas->sortBy('nombre'),
            default    => $filas->sortBy([['monto', 'desc'], ['nombre', 'asc']]),
        })->values();

        $montoTotal = (int) $filas->sum('monto');

        $filas = $filas->map(fn ($f) => $f + ['porcentaje' => $montoTotal > 0 ? round($f['monto'] * 100 / $montoTotal, 1) : 0.0]);

        $resumenProveedores = $filas
            ->groupBy(fn ($f) => $f['proveedor_id'] ?? 0)
            ->map(fn ($g) => [
                'proveedor'    => $g->first()['proveedor'],
                'subproductos' => $g->count(),
                'cantidad'     => (int) $g->sum('cantidad'),
                'monto'        => (int) $g->sum('monto'),
                'costo'        => round((float) $g->sum('costo_total'), 2),
                'porcentaje'   => $montoTotal > 0 ? round($g->sum('monto') * 100 / $montoTotal, 1) : 0.0,
            ])
            ->sortByDesc('monto')
            ->values();

        return [
            'filas'       => $filas,
            'proveedores' => $resumenProveedores,
            'totales'     => [
                'subproductos'        => $filas->count(),
                'con_ventas'          => $filas->where('cantidad', '>', 0)->count(),
                'cantidad'            => (int) $filas->sum('cantidad'),
                'monto'               => $montoTotal,
                'costo'               => round((float) $filas->sum('costo_total'), 2),
                'sin_precio_compra'   => $filas->whereNull('precio_compra_neto')->count(),
            ],
        ];
    }

    /** Tramos rápidos de fecha: devuelve [desde, hasta]. */
    public static function rango(string $clave, ?Carbon $hoy = null): array
    {
        $hoy ??= Carbon::now();

        return match ($clave) {
            'hoy'         => [$hoy->copy(), $hoy->copy()],
            'semana'      => [$hoy->copy()->subDays(6), $hoy->copy()],
            'treinta'     => [$hoy->copy()->subDays(29), $hoy->copy()],
            'mesAnterior' => [$hoy->copy()->subMonthNoOverflow()->startOfMonth(), $hoy->copy()->subMonthNoOverflow()->endOfMonth()],
            'anio'        => [$hoy->copy()->startOfYear(), $hoy->copy()],
            'anioAnterior' => [$hoy->copy()->subYear()->startOfYear(), $hoy->copy()->subYear()->endOfYear()],
            default       => [$hoy->copy()->startOfMonth(), $hoy->copy()],
        };
    }

    /** Normaliza fechas inválidas o invertidas. */
    public static function fechas(string $desde, string $hasta): array
    {
        try {
            $d = Carbon::parse($desde)->startOfDay();
            $h = Carbon::parse($hasta)->endOfDay();
        } catch (\Throwable $e) {
            $d = Carbon::now()->startOfMonth();
            $h = Carbon::now()->endOfDay();
        }

        return $d->gt($h) ? [$h->copy()->startOfDay(), $d->copy()->endOfDay()] : [$d, $h];
    }

    public static function etiquetaProveedor(string $proveedor): string
    {
        if ($proveedor === '') {
            return 'Todos los proveedores';
        }
        if ($proveedor === 'sin') {
            return 'Sin proveedor';
        }

        return ucwords((string) DB::table('proveedores')->where('id', (int) $proveedor)->value('titulo')) ?: 'Proveedor';
    }
}
