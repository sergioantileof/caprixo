<?php

namespace App\Services;

use App\Models\ComprasEncabezado;
use App\Models\ComprasProducto;
use Illuminate\Database\Eloquent\Builder;

/**
 * Búsqueda de compras (facturas) por documento, proveedor, producto o materia prima.
 * La usan el listado de compras y la exportación a Excel, para que ambos entreguen lo mismo.
 */
class ComprasBuscador
{
    /** Filtros que acepta (todos opcionales). */
    public const VACIOS = [
        'estado' => '', 'medio' => '', 'proveedor' => '', 'desde' => '', 'hasta' => '',
        'numero' => '', 'producto' => '', 'tipoItem' => '', 'tipoDoc' => '',
        'montoMin' => '', 'montoMax' => '', 'origen' => '',
    ];

    private static function like(string $t): string
    {
        return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim($t))) . '%';
    }

    /** Palabras del texto de producto: todas deben aparecer (en cualquier orden). */
    public static function terminos(string $texto): array
    {
        return array_values(array_filter(preg_split('/\s+/u', mb_strtolower(trim($texto))), fn ($t) => $t !== ''));
    }

    /** Restringe líneas de compra a las que coinciden con el producto / materia prima buscado y el tipo de ítem. */
    public static function filtroLineas(Builder|\Illuminate\Database\Eloquent\Relations\Relation $q, string $producto, string $tipoItem)
    {
        // mp = materia prima · sp = producto que se revende · in = insumo (según la categoría de la materia prima)
        if ($tipoItem === 'mp') {
            $q->whereHas('materiaPrima', fn ($m) => $m->where(fn ($w) => $w->where('categoria', 'materia prima')->orWhereNull('categoria')));
        } elseif ($tipoItem === 'sp') {
            $q->where(fn ($w) => $w->whereNotNull('subproducto_id')->orWhereHas('materiaPrima', fn ($m) => $m->where('categoria', 'subproducto')));
        } elseif ($tipoItem === 'in') {
            $q->whereHas('materiaPrima', fn ($m) => $m->where('categoria', 'insumo'));
        } elseif ($tipoItem === 'ma') {
            $q->whereHas('materiaPrima', fn ($m) => $m->where('categoria', 'maquinaria'));
        }

        foreach (self::terminos($producto) as $t) {
            $l = self::like($t);
            $q->where(function ($w) use ($l) {
                $w->whereHas('materiaPrima', fn ($m) => $m->whereRaw('LOWER(titulo) LIKE ?', [$l]))
                  ->orWhereHas('subproducto', function ($s) use ($l) {
                      $s->whereRaw('LOWER(subtitulo) LIKE ?', [$l])
                        ->orWhereRaw('LOWER(codigo_barra) LIKE ?', [$l])
                        ->orWhereHas('producto', fn ($p) => $p->whereRaw('LOWER(titulo) LIKE ?', [$l]));
                  });
            });
        }

        return $q;
    }

    public static function consulta(array $f): Builder
    {
        $f = array_merge(self::VACIOS, $f);
        $q = ComprasEncabezado::query();

        if ($f['estado'] !== '' && $f['estado'] !== null) {
            $q->where('estado_id', (int) $f['estado']);
        }
        if ($f['medio'] !== '') {
            $q->where('medio_pago', $f['medio']);
        }
        if ($f['tipoDoc'] !== '') {
            $q->where('tipo_documento', $f['tipoDoc']);
        }
        if (trim((string) $f['numero']) !== '') {
            $n = preg_replace('/\D+/', '', (string) $f['numero']);
            if ($n !== '') {
                $q->whereRaw('CAST(numero_documento AS TEXT) LIKE ?', ['%' . $n . '%']);
            }
        }
        if (trim((string) $f['proveedor']) !== '') {
            $texto = trim((string) $f['proveedor']);
            $digitos = preg_replace('/\D+/', '', $texto);
            $q->whereHas('proveedor', function ($p) use ($texto, $digitos) {
                $p->whereRaw('LOWER(titulo) LIKE ?', [self::like($texto)]);
                if (strlen($digitos) >= 5) {          // parece un RUT (con o sin puntos y guion)
                    $p->orWhereRaw('CAST(rut AS TEXT) LIKE ?', ['%' . $digitos . '%']);
                }
            });
        }
        if ($f['desde'] !== '') {
            $q->where('created_at', '>=', $f['desde'] . ' 00:00:00');
            $q->where('created_at', '<=', ($f['hasta'] !== '' ? $f['hasta'] : $f['desde']) . ' 23:59:59');
        } elseif ($f['hasta'] !== '') {
            $q->where('created_at', '<=', $f['hasta'] . ' 23:59:59');
        }
        if ($f['montoMin'] !== '' && is_numeric($f['montoMin'])) {
            $q->where('total', '>=', (int) $f['montoMin']);
        }
        if ($f['montoMax'] !== '' && is_numeric($f['montoMax'])) {
            $q->where('total', '<=', (int) $f['montoMax']);
        }
        if ($f['origen'] === 'factura') {
            $q->whereNotNull('factura_carga_id');
        } elseif ($f['origen'] === 'manual') {
            $q->whereNull('factura_carga_id');
        }

        if (trim((string) $f['producto']) !== '' || $f['tipoItem'] !== '') {
            $q->whereHas('productos', fn ($l) => self::filtroLineas($l, (string) $f['producto'], (string) $f['tipoItem']));
        }

        return $q;
    }

    /** ¿El filtro busca por producto / materia prima? (entonces se muestran las líneas coincidentes) */
    public static function buscaProducto(array $f): bool
    {
        return trim((string) ($f['producto'] ?? '')) !== '' || ($f['tipoItem'] ?? '') !== '';
    }

    /** Líneas de una compra que coinciden con la búsqueda (o todas si no se busca por producto). */
    public static function lineasDe(array $f): \Closure
    {
        return function ($l) use ($f) {
            if (self::buscaProducto($f)) {
                self::filtroLineas($l, (string) ($f['producto'] ?? ''), (string) ($f['tipoItem'] ?? ''));
            }
            $l->with(['subproducto.producto', 'materiaPrima'])->orderBy('id');
        };
    }
}
