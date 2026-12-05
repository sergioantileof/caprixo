<?php

namespace App\Services\Facturas;

use App\Models\ComprasEncabezado;
use App\Models\ComprasProducto;
use App\Models\FacturaCarga;
use App\Models\FacturaItemAlias;
use App\Models\MateriaPrima;
use App\Models\Proveedor;
use App\Services\RutService;
use App\Services\StockService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Convierte una pre-carga revisada en una compra real (compras_encabezados + compras_productos). */
class FacturaAprobacionService
{
    public function __construct(private FacturaCargaService $cargas)
    {
    }

    /**
     * Problemas que impiden aprobar (lista vacía = se puede aprobar). Sirve también para avisar en pantalla.
     *
     * @return array<int,string>
     */
    public function bloqueos(FacturaCarga $c): array
    {
        $c->loadMissing('items');
        $p = [];

        if (!$c->editable()) {
            $p[] = 'La carga ya fue ' . strtolower(FacturaCarga::ESTADOS[$c->estado] ?? $c->estado) . '.';
        }
        if ($c->tipo_documento === 'nota_credito') {
            $p[] = 'Las notas de crédito no se registran como compra.';
        }
        if (!$c->proveedor_rut || (string) $c->proveedor_dv === '' || !RutService::esValido($c->proveedor_rut . $c->proveedor_dv)) {
            $p[] = 'El RUT del proveedor no es válido.';
        } elseif (!Proveedor::where('rut', $c->proveedor_rut)->exists() && trim((string) $c->proveedor_nombre) === '') {
            $p[] = 'Falta el nombre del proveedor nuevo.';
        }
        if (!$c->numero_documento) {
            $p[] = 'Falta el número del documento.';
        } elseif ($c->numero_documento > 2147483647) {
            $p[] = 'El número del documento es demasiado grande.';
        }
        if (!$c->fecha_documento) {
            $p[] = 'Falta la fecha del documento.';
        }
        if (!in_array($c->medio_pago, Normalizador::MEDIOS_PAGO, true)) {
            $p[] = 'Elige el medio de pago.';
        }
        if ((int) $c->total <= 0) {
            $p[] = 'El total debe ser mayor a cero.';
        }

        $validas = 0;
        foreach ($c->items as $i) {
            if ($i->destino === 'omitir') {
                continue;
            }
            $validas++;
            if (in_array($i->destino, ['subproducto', 'materia_prima'], true)) {
                $existe = $i->item_id && DB::table($i->destino === 'subproducto' ? 'subproductos' : 'materia_primas')->where('id', $i->item_id)->exists();
                if (!$existe) {
                    $p[] = "Línea {$i->linea}: elige el " . ($i->destino === 'subproducto' ? 'subproducto' : 'insumo') . '.';
                }
            } elseif ($i->destino === 'nueva_materia_prima') {
                if (trim((string) ($i->nueva_titulo ?: $i->descripcion)) === '') {
                    $p[] = "Línea {$i->linea}: falta el nombre de la materia prima nueva.";
                }
                if ($i->nueva_reventa) {
                    $prod = (string) $i->nueva_producto;
                    if ($prod === 'nuevo') {
                        if (!$i->nueva_subcategoria_id || !DB::table('subcategorias')->where('id', $i->nueva_subcategoria_id)->exists()) {
                            $p[] = "Línea {$i->linea}: elige la subcategoría del producto nuevo.";
                        }
                    } elseif ($prod === '' || !DB::table('productos')->where('id', (int) $prod)->exists()) {
                        $p[] = "Línea {$i->linea}: elige el producto al que pertenece el subproducto de reventa.";
                    }
                    if ((int) $i->nueva_precio_venta <= 0) {
                        $p[] = "Línea {$i->linea}: indica el precio de venta del subproducto de reventa.";
                    }
                }
            } else {
                $p[] = "Línea {$i->linea}: indica a qué corresponde (subproducto, materia prima, nueva o no registrar).";
            }
            if ((float) $i->cantidad <= 0) {
                $p[] = "Línea {$i->linea}: la cantidad debe ser mayor a cero.";
            }
        }
        if ($validas === 0) {
            $p[] = 'No hay líneas para registrar.';
        }

        $provId = $c->proveedor_rut ? Proveedor::where('rut', $c->proveedor_rut)->value('id') : null;
        if ($provId && $c->numero_documento && $c->tipo_documento
            && ComprasEncabezado::where('proveedor_id', $provId)->where('tipo_documento', $c->tipo_documento)->where('numero_documento', $c->numero_documento)->exists()) {
            $p[] = 'Ya existe una compra de este proveedor con el mismo tipo y número de documento.';
        }

        return $p;
    }

    /**
     * @param array{con_stock?:bool,actualizar_costos?:bool} $op
     * @return array{compra:ComprasEncabezado,avisos:array<int,string>}
     */
    public function aprobar(FacturaCarga $carga, int $userId, array $op = []): array
    {
        $conStock = (bool) ($op['con_stock'] ?? true);
        $actualizar = (bool) ($op['actualizar_costos'] ?? false);

        $r = DB::transaction(function () use ($carga, $userId, $conStock, $actualizar) {
            $c = FacturaCarga::whereKey($carga->id)->lockForUpdate()->firstOrFail();
            if ($problemas = $this->bloqueos($c)) {
                throw new DomainException(implode(' ', array_slice($problemas, 0, 3)));
            }

            $avisos = [];
            $fecha = Carbon::parse($c->fecha_documento)->toDateString();
            $creado = $fecha . ' 12:00:00';

            // Proveedor existente o nuevo
            $prov = Proveedor::where('rut', $c->proveedor_rut)->first()
                ?? Proveedor::create(['rut' => $c->proveedor_rut, 'dv' => $c->proveedor_dv, 'titulo' => mb_substr(trim((string) $c->proveedor_nombre), 0, 80), 'activo' => true]);

            $items = $c->items->where('destino', '!=', 'omitir')->values();
            $estado = $conStock ? (int) config('facturas.estado_con_stock', 8) : (int) config('facturas.estado_sin_stock', 3);

            $compra = ComprasEncabezado::create([
                'medio_pago'       => $c->medio_pago,
                'fecha'            => $fecha,
                'tipo_documento'   => mb_substr((string) $c->tipo_documento, 0, 15),
                'numero_documento' => (int) $c->numero_documento,
                'cantidad'         => max(1, (int) round((float) $items->sum('cantidad'))),
                'iva'              => (int) $c->iva,
                'neto'             => (int) $c->neto,
                'total'            => (int) $c->total,
                'exento'           => (int) $c->exento,
                'otros_impuestos'  => (int) $c->otros_impuestos,
                'descuento'        => (int) $c->descuento,
                'user_id'          => $userId,
                'estado_id'        => $estado,
                'proveedor_id'     => $prov->id,
                'factura_carga_id' => $c->id,
                'archivo_path'     => $c->archivo_path,
                'created_at'       => $creado,
                'updated_at'       => $creado,
            ]);

            foreach ($items as $i) {
                $subId = null;
                $mpId = null;
                $precioVenta = 0;

                if ($i->destino === 'nueva_materia_prima') {
                    $unitBruto = (int) round((float) $i->precio_unitario_neto * (1 + (float) config('facturas.iva', 0.19)));
                    $calc = MateriaPrima::calcular($unitBruto, 1);
                    $titulo = mb_substr(trim((string) ($i->nueva_titulo ?: mb_convert_case(mb_strtolower($i->descripcion), MB_CASE_TITLE))), 0, 150);
                    $reventa = (bool) $i->nueva_reventa;
                    $mp = MateriaPrima::create([
                        'empresa' => $i->nueva_empresa ?: 'amasandería', 'categoria' => $reventa ? 'subproducto' : (in_array($i->nueva_categoria, ['materia prima', 'insumo', 'maquinaria'], true) ? $i->nueva_categoria : 'materia prima'),
                        'titulo' => $titulo,
                        'formato' => $i->nueva_formato ?: self::formatoDesde($i->unidad),
                        'cantidad' => 1, 'precio' => $unitBruto, 'iva' => $calc['iva'], 'neto' => $calc['neto'], 'neto_unidad' => $calc['neto_unidad'],
                        'proveedor_id' => $prov->id, 'user_id' => $userId, 'estado_id' => 1,
                    ]);
                    $avisos[] = 'Se creó ' . (match ($mp->categoria) { 'insumo' => 'el insumo', 'maquinaria' => 'la maquinaria', default => 'la materia prima' }) . " «{$mp->titulo}».";

                    if ($reventa) {
                        $subId = $this->crearSubproductoReventa($i, $mp, $titulo, $prov->id);
                        $precioVenta = (int) $i->nueva_precio_venta;
                        $avisos[] = "Se creó el subproducto de reventa «{$titulo}» (queda inactivo y no público hasta que lo publiques).";
                    } else {
                        $mpId = $mp->id;
                    }
                } elseif ($i->destino === 'materia_prima') {
                    $mpId = (int) $i->item_id;
                } else {
                    $subId = (int) $i->item_id;
                    $precioVenta = (int) DB::table('subproductos')->where('id', $subId)->value('precio');
                }

                $cant = (float) $i->cantidad;
                ComprasProducto::create([
                    'precio_unitario'      => $cant > 0 ? (int) round($i->total / $cant) : 0,
                    'precio_unitario_neto' => $i->precio_unitario_neto,
                    'margen_porcentaje'    => 0,
                    'precio_venta'         => $precioVenta,
                    'cantidad'             => $cant,
                    'iva'                  => $i->iva,
                    'neto'                 => $i->neto,
                    'total'                => $i->total,
                    'descuento'            => $i->descuento,
                    'subproducto_id'       => $subId,
                    'materia_prima_id'     => $mpId,
                    'descripcion'          => $i->descripcion,
                    'codigo_proveedor'     => $i->codigo,
                    'unidad'               => $i->unidad,
                    'compra_id'            => $compra->id,
                    'user_id'              => $userId,
                    'estado_id'            => $estado,
                    'created_at'           => $creado,
                    'updated_at'           => $creado,
                ]);

                // Memoria: la próxima factura de este proveedor se empareja sola
                $norm = mb_substr(Coincidencias::normalizar($i->descripcion), 0, 160);
                if ($norm !== '') {
                    FacturaItemAlias::updateOrCreate(
                        ['proveedor_rut' => $c->proveedor_rut, 'descripcion_norm' => $norm],
                        ['destino' => $subId ? 'subproducto' : 'materia_prima', 'item_id' => $subId ?: $mpId],
                    );
                }

                if ($actualizar && $i->destino !== 'nueva_materia_prima') {
                    if ($msg = $this->actualizarCosto($subId, $mpId, $i->precio_unitario_neto, $fecha, $compra->id)) {
                        $avisos[] = $msg;
                    }
                }
            }

            $c->forceFill([
                'estado' => FacturaCarga::APROBADA, 'compra_id' => $compra->id, 'proveedor_id' => $prov->id,
                'aprobada_por' => $userId, 'aprobada_at' => now(), 'error_mensaje' => null,
            ])->save();

            return ['compra' => $compra, 'avisos' => $avisos, 'carga' => $c, 'lineas' => $items->count()];
        });

        StockService::olvidar();
        $this->cargas->log($r['carga'], 'aprobada', 'Aprobada: compra CX-' . str_pad((string) $r['compra']->id, 6, '0', STR_PAD_LEFT) . ' con ' . $r['lineas'] . ' líneas.', 'info', ['compra_id' => $r['compra']->id], $userId);

        return ['compra' => $r['compra'], 'avisos' => $r['avisos']];
    }

    /**
     * Crea el subproducto de un artículo de reventa y lo enlaza con su materia prima.
     * Todo subproducto queda así representado en materia_primas (tipo reventa).
     */
    private function crearSubproductoReventa($i, MateriaPrima $mp, string $titulo, int $proveedorId): int
    {
        $ahora = now();
        $prod = (string) $i->nueva_producto;

        if ($prod === 'nuevo') {
            $sub = DB::table('subcategorias as s')->join('categorias as c', 'c.id', '=', 's.categoria_id')
                ->where('s.id', $i->nueva_subcategoria_id)->first(['s.slug as sub', 'c.slug as cat']);
            $slugProd = $this->slug($titulo);
            $productoId = DB::table('productos')->insertGetId([
                'titulo' => mb_substr($titulo, 0, 40), 'slug' => $slugProd,
                'publico' => false, 'activo' => false, 'subcategoria_id' => (int) $i->nueva_subcategoria_id,
                'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
            $slugSp = trim(($sub->cat ?? '') . '-' . ($sub->sub ?? '') . '-' . $slugProd, '-');
            $subtitulo = 'Unidad';
        } else {
            $productoId = (int) $prod;
            $p = DB::table('productos as p')->join('subcategorias as s', 's.id', '=', 'p.subcategoria_id')->join('categorias as c', 'c.id', '=', 's.categoria_id')
                ->where('p.id', $productoId)->first(['p.slug as prod', 'p.titulo']);
            $subtitulo = mb_substr(trim($titulo), 0, 40);
            $slugSp = $this->slug(($p->prod ?? 'producto') . '-' . $subtitulo);
        }

        $campos = [
            'slug' => mb_substr($slugSp, 0, 150) . '-' . $mp->id, 'codigo_barra' => mb_substr((string) ($i->nueva_codigo_barra ?: ''), 0, 50),
            'subtitulo' => $subtitulo, 'precio' => (int) $i->nueva_precio_venta, 'imagen' => '', 'descripcion' => '',
            'cantidad' => 0, 'enstock' => false, 'publico' => false, 'activo' => false,
            'producto_id' => $productoId, 'estado_id' => 1, 'created_at' => $ahora, 'updated_at' => $ahora,
        ];
        foreach (['tipo_venta' => 'unidad', 'precio_compra_neto' => (int) round((float) $i->precio_unitario_neto), 'proveedor_id' => $proveedorId] as $col => $val) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('subproductos', $col)) {
                $campos[$col] = $val;
            }
        }
        $subId = (int) DB::table('subproductos')->insertGetId($campos);

        // Enlace con la materia prima: tipo reventa (si el módulo de stock ya agregó las columnas)
        $upd = [];
        if (\Illuminate\Support\Facades\Schema::hasColumn('materia_primas', 'tipo')) {
            $upd['tipo'] = 'reventa';
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('materia_primas', 'subproducto_id')) {
            $upd['subproducto_id'] = $subId;
        }
        if ($upd) {
            DB::table('materia_primas')->where('id', $mp->id)->update($upd);
        }

        return $subId;
    }

    private function slug(string $t): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(\Illuminate\Support\Str::ascii($t))), '-') ?: 'item';
    }

    public function rechazar(FacturaCarga $carga, int $userId, string $motivo): void
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 3) {
            throw new DomainException('Indica el motivo del rechazo.');
        }
        if (!$carga->editable() && $carga->estado !== FacturaCarga::EN_COLA) {
            throw new DomainException('Esta carga ya fue aprobada o rechazada.');
        }
        $carga->update(['estado' => FacturaCarga::RECHAZADA, 'rechazo_motivo' => mb_substr($motivo, 0, 255)]);
        $this->cargas->log($carga, 'rechazada', $motivo, 'warning', [], $userId);
    }

    /** Actualiza el costo del ítem solo si esta es la compra más reciente. Devuelve un aviso si no se pudo. */
    private function actualizarCosto(?int $subId, ?int $mpId, float $netoUnitario, string $fecha, int $compraId): ?string
    {
        $posterior = DB::table('compras_productos as cp')->join('compras_encabezados as ce', 'ce.id', '=', 'cp.compra_id')
            ->when($subId, fn ($q) => $q->where('cp.subproducto_id', $subId))
            ->when($mpId, fn ($q) => $q->where('cp.materia_prima_id', $mpId))
            ->where('ce.id', '!=', $compraId)->where('ce.fecha', '>', $fecha)->exists();
        if ($posterior) {
            return null; // hay una compra más nueva: su costo manda
        }

        if ($subId) {
            DB::table('subproductos')->where('id', $subId)->update(['precio_compra_neto' => round($netoUnitario, 2), 'updated_at' => now()]);

            return null;
        }

        $mp = MateriaPrima::find($mpId);
        if (!$mp) {
            return null;
        }
        if ((int) $mp->cantidad !== 1) {
            return "«{$mp->titulo}»: no se actualizó el costo porque su formato trae {$mp->cantidad} unidades (revísalo a mano).";
        }

        $neto = (int) round($netoUnitario);
        $precio = (int) round($neto * (1 + (float) config('facturas.iva', 0.19)));
        $mp->update(['precio' => $precio, 'neto' => $neto, 'iva' => $precio - $neto, 'neto_unidad' => round($netoUnitario, 2)]);

        return null;
    }

    private static function formatoDesde(?string $unidad): string
    {
        $u = mb_strtolower(trim((string) $unidad));

        return match (true) {
            in_array($u, ['kg', 'kgs', 'kilo', 'kilos', 'k'], true) => 'kilo',
            in_array($u, ['sc', 'saco', 'sacos'], true) => 'saco',
            in_array($u, ['lt', 'lts', 'l', 'litro', 'litros', 'bidon', 'bidón'], true) => 'bidón',
            in_array($u, ['cj', 'caja', 'cajas'], true) => 'caja',
            in_array($u, ['pq', 'paq', 'paquete'], true) => 'paquete',
            default => 'unidad',
        };
    }
}
