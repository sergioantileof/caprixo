<?php

namespace App\Services;

use App\Models\StockMovimiento;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Lee las tablas de compras, ventas y movimientos y se las entrega a StockCalculator. */
class StockService
{
    private static ?array $cache = null;

    public static function olvidar(): void
    {
        self::$cache = null;
    }

    /** Todos los datos necesarios para calcular el stock (una vez por request). */
    public static function datos(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $filas = fn ($consulta) => $consulta->get()->map(fn ($r) => (array) $r)->all();

        $recetas = [];
        if (Schema::hasTable('recetas') && Schema::hasColumn('recetas', 'subproducto_id')) {
            $recetas = $filas(DB::table('recetas as r')
                ->join('receta_ingredientes as ri', 'ri.receta_id', '=', 'r.id')
                ->whereNotNull('r.subproducto_id')
                ->orderBy('r.id')->orderBy('ri.orden')
                ->select('r.id as receta_id', 'r.titulo', 'r.rendimiento', 'r.subproducto_id', 'ri.materia_prima_id', 'ri.cantidad', 'ri.unidad'));
        }

        return self::$cache = [
            'materias' => $filas(DB::table('materia_primas as m')
                ->leftJoin('proveedores as v', 'v.id', '=', 'm.proveedor_id')
                ->select('m.id', 'm.titulo', 'm.formato', 'm.cantidad', 'm.neto', 'm.neto_unidad', 'm.empresa', 'm.categoria',
                    'm.estado_id', 'm.tipo', 'm.subproducto_id', 'm.stock_minimo', 'm.proveedor_id', 'v.titulo as proveedor')),

            'subproductos' => $filas(DB::table('subproductos as s')
                ->join('productos as p', 'p.id', '=', 's.producto_id')
                ->join('subcategorias as sc', 'sc.id', '=', 'p.subcategoria_id')
                ->join('categorias as c', 'c.id', '=', 'sc.categoria_id')
                ->select('s.id', 's.subtitulo', 's.codigo_barra', 's.estado_id', 's.stock_minimo', 'p.titulo as producto', 'c.titulo as categoria')),

            'ledger' => $filas(DB::table('stock_movimientos')->orderBy('fecha')->orderBy('id')),

            'compras' => $filas(DB::table('compras_productos as cp')
                ->join('compras_encabezados as ce', 'ce.id', '=', 'cp.compra_id')
                ->whereIn('ce.estado_id', config('stock.compras_estados', [4, 8]))
                ->select(array_merge(
                    ['cp.id', 'cp.compra_id', 'cp.subproducto_id', 'cp.cantidad', 'cp.neto', 'cp.created_at as fecha', 'ce.tipo_documento', 'ce.numero_documento'],
                    // compras de materias primas (facturas de proveedor): la línea apunta a materia_prima_id en vez de subproducto_id
                    Schema::hasColumn('compras_productos', 'materia_prima_id') ? ['cp.materia_prima_id'] : []
                ))),

            'ventas' => $filas(DB::table('pedido_productos as pp')
                ->join('pedido_encabezados as e', 'e.id', '=', 'pp.pedido_id')
                ->whereIn('e.estado_id', config('stock.ventas_estados', [5, 6, 7, 8]))
                ->select('pp.id', 'pp.subproducto_id', 'pp.cantidad', 'pp.pedido_id', 'e.created_at as fecha')),

            'recetas' => $recetas,
        ];
    }

    public static function resumen(): array
    {
        return StockCalculator::resumen(self::datos());
    }

    /** ['materia_prima_id' => ..., 'subproducto_id' => ..., 'tipo' => ...] o null si el ítem no existe. */
    public static function resolverItem(string $clave): ?array
    {
        if (!preg_match('/^(mp|sp)-(\d+)$/', $clave, $m)) {
            return null;
        }

        $resumen = self::resumen();
        if (!isset($resumen[$clave])) {
            return null;
        }

        return [
            'materia_prima_id' => $m[1] === 'mp' ? (int) $m[2] : null,
            'subproducto_id'   => $m[1] === 'sp' ? (int) $m[2] : null,
            'tipo'             => $resumen[$clave]['tipo'],
            'stock'            => $resumen[$clave]['stock'],
            'inicializado'     => $resumen[$clave]['inicializado'],
        ];
    }

    /**
     * Registra un movimiento manual. $cantidad va con signo (entrada +, salida −, ajuste +/−).
     */
    public static function registrar(string $clave, string $tipo, string $motivo, float $cantidad, ?float $costo = null, ?string $fecha = null,
        ?string $documento = null, ?int $proveedorId = null, ?string $nota = null): StockMovimiento
    {
        $item = self::resolverItem($clave);
        if (!$item) {
            throw new \InvalidArgumentException('El ítem no existe.');
        }

        $mov = StockMovimiento::create([
            'fecha'            => $fecha ? Carbon::parse($fecha) : now(),
            'tipo'             => $tipo,
            'motivo'           => $motivo,
            'materia_prima_id' => $item['materia_prima_id'],
            'subproducto_id'   => $item['subproducto_id'],
            'cantidad'         => round($cantidad, 3),
            'costo_unitario'   => $costo,
            'documento'        => $documento ?: null,
            'proveedor_id'     => $proveedorId ?: null,
            'nota'             => $nota ?: null,
            'user_id'          => auth()->id(),
        ]);

        self::olvidar();

        return $mov;
    }

    /**
     * Conteo físico. Si el ítem no tiene conteo inicial, lo crea; si ya lo tiene,
     * registra el ajuste por la diferencia entre lo contado y el stock calculado.
     * Devuelve 'inicial', 'ajuste' o null (sin diferencia).
     */
    public static function contar(string $clave, float $contado, ?string $nota = null): ?string
    {
        $item = self::resolverItem($clave);
        if (!$item) {
            throw new \InvalidArgumentException('El ítem no existe.');
        }

        if (!$item['inicializado']) {
            self::registrar($clave, 'ajuste', 'ajuste_inicial', $contado, null, null, null, null, $nota ?: 'Conteo inicial');

            return 'inicial';
        }

        $diferencia = round($contado - (float) $item['stock'], 3);
        if (abs($diferencia) < 0.0005) {
            return null;
        }

        self::registrar($clave, 'ajuste', 'ajuste', $diferencia, null, null, null, null, $nota ?: 'Ajuste por conteo físico');

        return 'ajuste';
    }

    /** Tramos rápidos de fecha: [desde, hasta]. */
    public static function rango(string $clave): array
    {
        $hoy = Carbon::now();

        return match ($clave) {
            'hoy'          => [$hoy->copy(), $hoy->copy()],
            'semana'       => [$hoy->copy()->subDays(6), $hoy->copy()],
            'treinta'      => [$hoy->copy()->subDays(29), $hoy->copy()],
            'mesAnterior'  => [$hoy->copy()->subMonthNoOverflow()->startOfMonth(), $hoy->copy()->subMonthNoOverflow()->endOfMonth()],
            'anio'         => [$hoy->copy()->startOfYear(), $hoy->copy()],
            default        => [$hoy->copy()->startOfMonth(), $hoy->copy()],
        };
    }

    /** Fechas válidas (corrige vacías o invertidas). */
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
}
