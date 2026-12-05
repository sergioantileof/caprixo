<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Estadísticas del módulo de compras: gasto por período, productos y materias primas más comprados,
 * proveedores y estado del stock. Valores en CLP netos salvo que se indique.
 */
class EstadisticasCompras
{
    public const RANGOS = [
        'hoy'         => 'Hoy',
        'semana'      => '7 días',
        'treinta'     => '30 días',
        'mes'         => 'Mes en curso',
        'mesAnterior' => 'Mes anterior',
        'semestre'    => 'Últimos 6 meses',
        'anio'        => 'Año en curso',
        'doce'        => 'Últimos 12 meses',
        'todo'        => 'Todo el tiempo',
    ];

    /** Estados de compra que cuentan (los mismos que usa el stock). */
    public static function estados(): array
    {
        return config('stock.compras_estados', [4, 8]);
    }

    /** @return array{0:Carbon,1:Carbon} */
    public static function rango(string $clave): array
    {
        $hoy = Carbon::now();

        return match ($clave) {
            'hoy'         => [$hoy->copy()->startOfDay(), $hoy->copy()->endOfDay()],
            'semana'      => [$hoy->copy()->subDays(6)->startOfDay(), $hoy->copy()->endOfDay()],
            'treinta'     => [$hoy->copy()->subDays(29)->startOfDay(), $hoy->copy()->endOfDay()],
            'mesAnterior' => [$hoy->copy()->subMonthNoOverflow()->startOfMonth(), $hoy->copy()->subMonthNoOverflow()->endOfMonth()],
            'semestre'    => [$hoy->copy()->subMonthsNoOverflow(6)->addDay()->startOfDay(), $hoy->copy()->endOfDay()],
            'anio'        => [$hoy->copy()->startOfYear(), $hoy->copy()->endOfDay()],
            'doce'        => [$hoy->copy()->subMonthsNoOverflow(12)->addDay()->startOfDay(), $hoy->copy()->endOfDay()],
            'todo'        => [self::primeraCompra() ?? $hoy->copy()->startOfYear(), $hoy->copy()->endOfDay()],
            default       => [$hoy->copy()->startOfMonth(), $hoy->copy()->endOfDay()],
        };
    }

    public static function primeraCompra(): ?Carbon
    {
        $f = DB::table('compras_encabezados')->whereIn('estado_id', self::estados())->min('created_at');

        return $f ? Carbon::parse($f)->startOfDay() : null;
    }

    /* ------------------------------------------------------------------ */
    /*  Agrupación por tiempo (lógica pura)                                */
    /* ------------------------------------------------------------------ */

    /** dia | semana | mes según el largo del rango. */
    public static function granularidad(Carbon $d, Carbon $h, string $pedida = 'auto'): string
    {
        if (in_array($pedida, ['dia', 'semana', 'mes'], true)) {
            return $pedida;
        }
        $dias = (int) floor(abs($d->diffInDays($h))) + 1;

        return $dias <= 45 ? 'dia' : ($dias <= 200 ? 'semana' : 'mes');
    }

    public static function claveBucket(Carbon $f, string $g): string
    {
        return match ($g) {
            'dia'    => $f->format('Y-m-d'),
            'semana' => $f->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d'),
            default  => $f->format('Y-m'),
        };
    }

    public static function etiquetaBucket(string $clave, string $g): string
    {
        $f = Carbon::parse(strlen($clave) === 7 ? $clave . '-01' : $clave);

        return match ($g) {
            'dia'    => $f->format('d-m'),
            'semana' => 'Sem ' . $f->format('d-m'),
            default  => $f->format('m/Y'),
        };
    }

    /** Todas las claves del rango, para que los períodos sin compras aparezcan en cero. @return array<int,string> */
    public static function buckets(Carbon $d, Carbon $h, string $g): array
    {
        $out = [];
        $cur = Carbon::parse(self::claveBucket($d, $g) . (strlen(self::claveBucket($d, $g)) === 7 ? '-01' : ''))->startOfDay();
        $fin = $h->copy();
        $paso = 0;
        while ($cur->lte($fin) && $paso++ < 800) {
            $out[] = self::claveBucket($cur, $g);
            $cur = match ($g) {'dia' => $cur->addDay(), 'semana' => $cur->addWeek(), default => $cur->addMonthNoOverflow()->startOfMonth()};
        }

        return $out;
    }

    /* ------------------------------------------------------------------ */
    /*  Consultas                                                          */
    /* ------------------------------------------------------------------ */

    private static function encabezados(Carbon $d, Carbon $h)
    {
        return DB::table('compras_encabezados as ce')
            ->whereIn('ce.estado_id', self::estados())
            ->whereBetween('ce.created_at', [$d->copy()->startOfDay()->toDateTimeString(), $h->copy()->endOfDay()->toDateTimeString()]);
    }

    private static function lineas(Carbon $d, Carbon $h, string $tipo = 'todos')
    {
        $q = DB::table('compras_productos as cp')
            ->join('compras_encabezados as ce', 'ce.id', '=', 'cp.compra_id')
            ->whereIn('ce.estado_id', self::estados())
            ->whereBetween('ce.created_at', [$d->copy()->startOfDay()->toDateTimeString(), $h->copy()->endOfDay()->toDateTimeString()]);

        $tieneMp = Schema::hasColumn('compras_productos', 'materia_prima_id');
        if ($tieneMp) {
            $q->leftJoin('materia_primas as m', 'm.id', '=', 'cp.materia_prima_id');
        }

        // Categorías: mp = materia prima · sp = producto que se revende (subproducto directo o materia prima de reventa) · in = insumo
        if ($tipo === 'mp') {
            $tieneMp ? $q->whereNotNull('cp.materia_prima_id')->where(fn ($w) => $w->where('m.categoria', 'materia prima')->orWhereNull('m.categoria')) : $q->whereRaw('1 = 0');
        } elseif ($tipo === 'sp') {
            $tieneMp ? $q->where(fn ($w) => $w->whereNotNull('cp.subproducto_id')->orWhere('m.categoria', 'subproducto')) : $q->whereNotNull('cp.subproducto_id');
        } elseif ($tipo === 'in') {
            $tieneMp ? $q->where('m.categoria', 'insumo') : $q->whereRaw('1 = 0');
        } elseif ($tipo === 'ma') {
            $tieneMp ? $q->where('m.categoria', 'maquinaria') : $q->whereRaw('1 = 0');
        }

        return $q;
    }

    /** Totales de un rango: neto, total con IVA, documentos, proveedores. */
    public static function totales(Carbon $d, Carbon $h): array
    {
        $r = self::encabezados($d, $h)->selectRaw('COALESCE(SUM(ce.neto),0) as neto, COALESCE(SUM(ce.total),0) as total, COUNT(*) as docs, COUNT(DISTINCT ce.proveedor_id) as proveedores')->first();

        return ['neto' => (int) $r->neto, 'total' => (int) $r->total, 'docs' => (int) $r->docs, 'proveedores' => (int) $r->proveedores];
    }

    /** Tabla fija por temporalidad (no depende del rango elegido). */
    public static function porTemporalidad(): array
    {
        $filas = [];
        foreach (['hoy', 'semana', 'treinta', 'mes', 'semestre', 'anio', 'doce', 'todo'] as $k) {
            [$d, $h] = self::rango($k);
            $filas[] = ['clave' => $k, 'etiqueta' => self::RANGOS[$k]] + self::totales($d, $h);
        }

        return $filas;
    }

    /** Evolución del gasto neto en el rango. */
    public static function evolucion(Carbon $d, Carbon $h, string $g, string $tipo = 'todos'): array
    {
        $claves = array_fill_keys(self::buckets($d, $h, $g), ['neto' => 0, 'docs' => 0]);

        if ($tipo === 'todos') {
            $filas = self::encabezados($d, $h)->selectRaw('DATE(ce.created_at) as dia, SUM(ce.neto) as neto, COUNT(*) as docs')->groupByRaw('DATE(ce.created_at)')->get();
        } else {
            $filas = self::lineas($d, $h, $tipo)->selectRaw('DATE(ce.created_at) as dia, SUM(cp.neto) as neto, COUNT(DISTINCT cp.compra_id) as docs')->groupByRaw('DATE(ce.created_at)')->get();
        }
        foreach ($filas as $f) {
            $k = self::claveBucket(Carbon::parse($f->dia), $g);
            if (isset($claves[$k])) {
                $claves[$k]['neto'] += (int) $f->neto;
                $claves[$k]['docs'] += (int) $f->docs;
            }
        }

        return [
            'labels' => array_map(fn ($k) => self::etiquetaBucket($k, $g), array_keys($claves)),
            'neto'   => array_column($claves, 'neto'),
            'docs'   => array_column($claves, 'docs'),
        ];
    }

    /**
     * Ítems más comprados (materias primas y subproductos).
     *
     * @param string $orden monto | cantidad | veces
     */
    public static function topItems(Carbon $d, Carbon $h, string $tipo = 'todos', string $orden = 'monto', int $limite = 15): array
    {
        $tieneMp = Schema::hasColumn('compras_productos', 'materia_prima_id');
        $mpCol = $tieneMp ? 'cp.materia_prima_id' : 'NULL';

        $q = self::lineas($d, $h, $tipo)
            ->selectRaw("$mpCol as mp, cp.subproducto_id as sp, SUM(cp.cantidad) as cantidad, SUM(cp.neto) as neto, COUNT(DISTINCT cp.compra_id) as veces, MAX(ce.created_at) as ultima")
            ->groupByRaw($tieneMp ? 'cp.materia_prima_id, cp.subproducto_id' : 'cp.subproducto_id');
        $q->orderByDesc(match ($orden) {'cantidad' => 'cantidad', 'veces' => 'veces', default => 'neto'})->limit($limite);
        $filas = $q->get();

        $mpIds = $filas->pluck('mp')->filter()->unique()->all();
        $spIds = $filas->pluck('sp')->filter()->unique()->all();
        $mp = $mpIds ? DB::table('materia_primas')->whereIn('id', $mpIds)->get(['id', 'titulo', 'formato', 'categoria'])->keyBy('id') : collect();
        $sp = $spIds ? DB::table('subproductos as s')->join('productos as p', 'p.id', '=', 's.producto_id')->whereIn('s.id', $spIds)->get(['s.id', 's.subtitulo', 'p.titulo as producto'])->keyBy('id') : collect();

        $out = [];
        foreach ($filas as $f) {
            if ($f->mp) {
                $m = $mp[$f->mp] ?? null;
                $nombre = $m ? ucfirst($m->titulo) : 'Materia prima #' . $f->mp;
                $unidad = $m->formato ?? '';
                $tipoItem = \App\Models\MateriaPrima::CATEGORIAS[$m->categoria ?? ''] ?? 'Materia prima';
            } else {
                $s = $sp[$f->sp] ?? null;
                $nombre = $s ? ucwords(trim($s->producto . ' ' . $s->subtitulo)) : 'Subproducto #' . $f->sp;
                $unidad = 'unid';
                $tipoItem = \App\Models\MateriaPrima::CATEGORIAS['subproducto'];
            }
            $cant = (float) $f->cantidad;
            $out[] = [
                'nombre' => $nombre, 'tipo' => $tipoItem, 'unidad' => $unidad,
                'cantidad' => $cant, 'neto' => (int) $f->neto, 'veces' => (int) $f->veces,
                'costo_prom' => $cant > 0 ? round($f->neto / $cant) : 0,
                'ultima' => Carbon::parse($f->ultima)->format('d-m-Y'),
            ];
        }

        return $out;
    }

    /** Gasto por proveedor en el rango. */
    public static function porProveedor(Carbon $d, Carbon $h, int $limite = 10): array
    {
        $filas = self::encabezados($d, $h)
            ->leftJoin('proveedores as v', 'v.id', '=', 'ce.proveedor_id')
            ->selectRaw("COALESCE(v.titulo, 'Sin proveedor') as proveedor, SUM(ce.neto) as neto, COUNT(*) as docs")
            ->groupByRaw("COALESCE(v.titulo, 'Sin proveedor')")
            ->orderByDesc('neto')->limit($limite)->get();

        return $filas->map(fn ($f) => ['proveedor' => ucwords((string) $f->proveedor), 'neto' => (int) $f->neto, 'docs' => (int) $f->docs])->all();
    }

    /** Neto comprado por categoría: materia prima, producto que se revende e insumo. */
    public static function porTipo(Carbon $d, Carbon $h): array
    {
        $v = fn (string $t) => (int) self::lineas($d, $h, $t)->sum('cp.neto');

        return ['labels' => ['Materias primas', 'Productos (se revenden)', 'Insumos', 'Maquinaria'], 'valor' => [$v('mp'), $v('sp'), $v('in'), $v('ma')]];
    }

    /** Estado del stock actual y alertas de reposición. */
    public static function stock(int $limite = 8): array
    {
        $filas = StockService::resumen();
        $k = ['items' => 0, 'valor' => 0, 'bajo' => 0, 'sin_stock' => 0, 'sin_conteo' => 0];
        $alertas = [];
        foreach ($filas as $f) {
            if (!($f['activo'] ?? true)) {
                continue;
            }
            $k['items']++;
            $k['valor'] += (int) $f['valor'];
            match ($f['estado']) {
                'bajo' => $k['bajo']++,
                'sin_stock' => $k['sin_stock']++,
                'sin_conteo' => $k['sin_conteo']++,
                default => null,
            };
            if (in_array($f['estado'], ['bajo', 'sin_stock'], true)) {
                $alertas[] = ['nombre' => $f['nombre'], 'stock' => (float) $f['stock'], 'minimo' => (float) $f['minimo'], 'unidad' => $f['unidad'], 'estado' => $f['estado']];
            }
        }
        usort($alertas, fn ($a, $b) => [$a['estado'] === 'sin_stock' ? 0 : 1, $a['stock']] <=> [$b['estado'] === 'sin_stock' ? 0 : 1, $b['stock']]);

        return ['kpis' => $k, 'alertas' => array_slice($alertas, 0, $limite)];
    }

    /** Todo lo que muestra el panel para un rango. */
    public static function panel(Carbon $d, Carbon $h, string $tipo = 'todos', string $orden = 'monto', string $agrupar = 'auto'): array
    {
        $g = self::granularidad($d, $h, $agrupar);
        $actual = self::totales($d, $h);

        // Período anterior de igual duración (no aplica a "todo el tiempo")
        $previo = null;
        $dias = (int) floor(abs($d->diffInDays($h))) + 1;
        $primera = self::primeraCompra();
        if (!$primera || $d->gt($primera)) {
            $pH = $d->copy()->subDay()->endOfDay();
            $pD = $pH->copy()->subDays($dias - 1)->startOfDay();
            $previo = self::totales($pD, $pH);
            $previo['rango'] = $pD->format('d-m-Y') . ' → ' . $pH->format('d-m-Y');
        }

        return [
            'granularidad' => $g,
            'totales'      => $actual,
            'previo'       => $previo,
            'ticket'       => $actual['docs'] > 0 ? (int) round($actual['neto'] / $actual['docs']) : 0,
            'evolucion'    => self::evolucion($d, $h, $g, $tipo),
            'items'        => self::topItems($d, $h, $tipo, $orden, 15),
            'proveedores'  => self::porProveedor($d, $h, 10),
            'tipos'        => self::porTipo($d, $h),
        ];
    }

    /** Variación porcentual (null si no hay base de comparación). */
    public static function variacion(int|float $actual, int|float|null $previo): ?float
    {
        if ($previo === null || $previo <= 0) {
            return null;
        }

        return round(($actual - $previo) / $previo * 100, 1);
    }
}
