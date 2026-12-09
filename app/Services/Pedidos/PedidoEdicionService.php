<?php

namespace App\Services\Pedidos;

use App\Models\HaulmerTransaccion;
use App\Services\Haulmer\HaulmerConciliador;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Modificación de un pedido ya registrado: medio de pago, productos, cantidades y descuentos.
 * Mantiene al día pedido_encabezados, pedido_productos y pagos, y deja el registro de lo que cambió.
 */
class PedidoEdicionService
{
    /** pendiente, recibido, en proceso, en despacho, entregado, pagado */
    public const ESTADOS_EDITABLES = [3, 4, 5, 6, 7, 8];

    public const MEDIOS = [
        'efectivo'      => 'Efectivo',
        'debito'        => 'Débito',
        'credito'       => 'Crédito',
        'transferencia' => 'Transferencia',
        'tarjeta'       => 'Tarjeta',
    ];

    public const ENTREGAS = ['presencial' => 'Presencial', 'retiro' => 'Retiro en tienda', 'domicilio' => 'Domicilio'];

    /** Pagos vigentes (no anulados) del pedido. */
    private static function pagos(int $pedidoId)
    {
        return DB::table('pagos')->where('pedido_id', $pedidoId)->where('estado_id', '!=', (int) config('caja.estado_anulado', 10))->orderBy('id');
    }

    private static function transaccionPos(int $pedidoId): ?HaulmerTransaccion
    {
        if (!class_exists(HaulmerTransaccion::class) || !Schema::hasTable('haulmer_transacciones')) {
            return null;
        }

        return HaulmerTransaccion::where('pedido_id', $pedidoId)->first();
    }

    /**
     * Motivo por el que el pedido no se puede modificar (null si se puede).
     */
    public static function bloqueo(object $pedido): ?string
    {
        if (!in_array((int) $pedido->estado_id, self::ESTADOS_EDITABLES, true)) {
            $estado = DB::table('estados')->where('id', $pedido->estado_id)->value('titulo');

            return 'El pedido está «' . ($estado ?: 'sin estado') . '» y ya no se puede modificar.';
        }
        if ($pedido->caja_id) {
            $caja = DB::table('cajas')->where('id', $pedido->caja_id)->first(['id', 'aprobada_at']);
            if ($caja && $caja->aprobada_at) {
                return "La caja N° {$caja->id} ya fue aprobada: sus ventas no se pueden modificar.";
            }
        }
        $pagos = self::pagos((int) $pedido->id)->get(['id', 'token', 'medio_pago']);
        if ($pagos->count() > 1) {
            return 'El pedido tiene más de un pago (pago dividido): no se puede modificar desde aquí.';
        }
        if ($pedido->medio_pago === 'webpay' || $pagos->contains(fn ($p) => !empty($p->token) || $p->medio_pago === 'webpay')) {
            return 'El pedido se pagó online con Webpay: el cobro ya se hizo en el banco y no se puede modificar.';
        }

        return null;
    }

    /**
     * Datos para armar la pantalla de edición.
     *
     * @return array{pedido:object,lineas:array,pago:?object,bloqueo:?string,avisos:array<int,string>,pos:?HaulmerTransaccion}
     */
    public static function cargar(int $pedidoId): array
    {
        $pedido = DB::table('pedido_encabezados as e')
            ->leftJoin('users as c', 'c.id', '=', 'e.cliente_id')
            ->leftJoin('estados as s', 's.id', '=', 'e.estado_id')
            ->where('e.id', $pedidoId)
            ->first(['e.*', 'c.name as cliente_nombre', 'c.lastname as cliente_apellido', 's.titulo as estado']);
        if (!$pedido) {
            throw new DomainException("No existe el pedido N° {$pedidoId}.");
        }

        $lineas = DB::table('pedido_productos as pp')
            ->join('subproductos as sp', 'sp.id', '=', 'pp.subproducto_id')
            ->join('productos as p', 'p.id', '=', 'sp.producto_id')
            ->where('pp.pedido_id', $pedidoId)->orderBy('pp.id')
            ->get(['pp.id', 'pp.subproducto_id', 'pp.cantidad', 'pp.subtotal', 'pp.descuento', 'pp.total', 'p.titulo as producto', 'sp.subtitulo'])
            ->map(fn ($l) => [
                'id'             => (int) $l->id,
                'subproducto_id' => (int) $l->subproducto_id,
                'nombre'         => ucwords(trim($l->producto . ' ' . $l->subtitulo)),
                'precio'         => $l->cantidad > 0 ? (int) round($l->subtotal / $l->cantidad) : 0,
                'cantidad'       => (int) $l->cantidad,
                'descuento'      => (int) $l->descuento,
            ])->all();

        $avisos = [];
        if ($pedido->caja_id) {
            $caja = DB::table('cajas')->where('id', $pedido->caja_id)->first(['id', 'estado']);
            if ($caja && $caja->estado === 'cerrada') {
                $avisos[] = "La caja N° {$caja->id} ya está cerrada: al modificar esta venta el cierre guardado no se recalcula y la cuadratura de esa caja puede quedar distinta de lo declarado.";
            }
        }
        $pos = self::transaccionPos($pedidoId);
        if ($pos) {
            $avisos[] = 'La venta está conciliada con la transacción POS ' . ($pos->secuencia ?: '#' . $pos->id) . ' por $' . number_format($pos->monto, 0, ',', '.')
                . '. El medio de pago no se puede cambiar (manda el POS) y si cambia el total se deshace la conciliación.';
        }

        return ['pedido' => $pedido, 'lineas' => $lineas, 'pago' => self::pagos($pedidoId)->first(), 'bloqueo' => self::bloqueo($pedido), 'avisos' => $avisos, 'pos' => $pos];
    }

    /**
     * Calcula subtotales, descuentos y total. Si se indica un total deseado, la diferencia se reparte como
     * descuento adicional entre las líneas en proporción a lo que cada una vale.
     *
     * @param array<int,array<string,mixed>> $lineas precio, cantidad y descuento (en $) por línea
     * @return array{lineas:array,cantidad:int,subtotal:int,descuento:int,total:int,extra:int,error:?string}
     */
    public static function calcular(array $lineas, ?int $totalDeseado = null): array
    {
        $out = [];
        $sumNeto = 0;
        foreach (array_values($lineas) as $l) {
            $cant = max(1, (int) ($l['cantidad'] ?? 1));
            $precio = max(0, (int) ($l['precio'] ?? 0));
            $sub = $cant * $precio;
            $desc = min($sub, max(0, (int) ($l['descuento'] ?? 0)));
            $out[] = array_merge($l, ['cantidad' => $cant, 'precio' => $precio, 'subtotal' => $sub, 'descuento' => $desc, 'total' => $sub - $desc, 'extra' => 0]);
            $sumNeto += $sub - $desc;
        }

        $error = null;
        $extra = 0;
        if ($totalDeseado !== null) {
            $extra = $sumNeto - $totalDeseado;
            if ($totalDeseado < 0) {
                $error = 'El total deseado no puede ser negativo.';
                $extra = 0;
            } elseif ($extra < 0) {
                $error = 'El total deseado ($' . number_format($totalDeseado, 0, ',', '.') . ') es mayor que el total actual ($' . number_format($sumNeto, 0, ',', '.') . '). Para subirlo agrega productos o quita descuentos.';
                $extra = 0;
            } elseif ($extra > 0 && $sumNeto > 0) {
                // Reparto proporcional; lo que sobra por redondeo va a las líneas de mayor valor
                $asignado = 0;
                foreach ($out as $i => $l) {
                    $p = (int) floor($extra * $l['total'] / $sumNeto);
                    $out[$i]['extra'] = $p;
                    $asignado += $p;
                }
                $resto = $extra - $asignado;
                $orden = array_keys($out);
                usort($orden, fn ($a, $b) => $out[$b]['total'] <=> $out[$a]['total']);
                foreach ($orden as $i) {
                    if ($resto <= 0) {
                        break;
                    }
                    if ($out[$i]['total'] - $out[$i]['extra'] > 0) {
                        $out[$i]['extra']++;
                        $resto--;
                    }
                }
                foreach ($out as $i => $l) {
                    $out[$i]['descuento'] += $out[$i]['extra'];
                    $out[$i]['total'] -= $out[$i]['extra'];
                }
            }
        }

        return [
            'lineas'   => $out,
            'cantidad' => (int) array_sum(array_column($out, 'cantidad')),
            'subtotal' => (int) array_sum(array_column($out, 'subtotal')),
            'descuento' => (int) array_sum(array_column($out, 'descuento')),
            'total'    => (int) array_sum(array_column($out, 'total')),
            'extra'    => $error ? 0 : max(0, $extra),
            'error'    => $error,
        ];
    }

    /**
     * Guarda los cambios en pedido_encabezados, pedido_productos y pagos.
     *
     * @param array{lineas:array,medio:string,entrega:string,total_deseado:?int,motivo:string,doc_tipo:?string,doc_folio:?string} $d
     * @return array{total:int,total_anterior:int,desconciliada:bool}
     */
    public static function guardar(int $pedidoId, array $d, int $userId): array
    {
        $motivo = trim((string) ($d['motivo'] ?? ''));
        if (mb_strlen($motivo) < 5) {
            throw new DomainException('Indica el motivo de la modificación (mínimo 5 caracteres).');
        }
        if (!isset(self::MEDIOS[$d['medio'] ?? ''])) {
            throw new DomainException('Medio de pago no válido.');
        }
        if (!isset(self::ENTREGAS[$d['entrega'] ?? ''])) {
            throw new DomainException('Tipo de entrega no válido.');
        }
        if (!$d['lineas']) {
            throw new DomainException('El pedido debe tener al menos un producto. Para eliminar la venta completa usa «Anular venta» en la caja.');
        }

        $calc = self::calcular($d['lineas'], $d['total_deseado'] ?? null);
        if ($calc['error']) {
            throw new DomainException($calc['error']);
        }

        return DB::transaction(function () use ($pedidoId, $d, $userId, $motivo, $calc) {
            $pedido = DB::table('pedido_encabezados')->where('id', $pedidoId)->lockForUpdate()->first();
            if (!$pedido) {
                throw new DomainException('El pedido no existe.');
            }
            if ($bloqueo = self::bloqueo($pedido)) {
                throw new DomainException($bloqueo);
            }

            $antes = self::foto($pedidoId);
            $pago = self::pagos($pedidoId)->first();
            $medioCambia = $d['medio'] !== $pedido->medio_pago;
            $totalCambia = $calc['total'] !== (int) $pedido->total;
            $desconciliada = false;

            // Conciliación con el POS: el medio lo define el POS; si cambia el total ya no corresponde al cobro
            if ($pos = self::transaccionPos($pedidoId)) {
                if ($medioCambia) {
                    throw new DomainException('La venta está conciliada con el POS: el medio de pago lo define el POS y no se puede cambiar aquí. Si fue un error, quita primero la asociación en «Ventas POS».');
                }
                if ($totalCambia) {
                    HaulmerConciliador::desasociar($pos);
                    $desconciliada = true;
                }
            }

            // ---------- pedido_productos
            $ahora = now();
            $idsConservar = [];
            foreach ($calc['lineas'] as $l) {
                $fila = ['cantidad' => $l['cantidad'], 'subtotal' => $l['subtotal'], 'descuento' => $l['descuento'], 'total' => $l['total'], 'updated_at' => $ahora];
                if (!empty($l['id'])) {
                    DB::table('pedido_productos')->where('id', $l['id'])->where('pedido_id', $pedidoId)->update($fila);
                    $idsConservar[] = (int) $l['id'];
                } else {
                    $idsConservar[] = (int) DB::table('pedido_productos')->insertGetId($fila + [
                        'codigo_descuento' => null, 'subproducto_id' => (int) $l['subproducto_id'], 'pedido_id' => $pedidoId,
                        'user_id' => $pedido->user_id, 'estado_id' => $pedido->estado_id, 'created_at' => $pedido->created_at,
                    ]);
                }
            }
            DB::table('pedido_productos')->where('pedido_id', $pedidoId)->whereNotIn('id', $idsConservar)->delete();

            // ---------- pedido_encabezados
            $enc = [
                'tipo_entrega' => $d['entrega'], 'medio_pago' => $d['medio'], 'cantidad' => $calc['cantidad'],
                'subtotal' => $calc['subtotal'], 'descuento' => $calc['descuento'], 'total' => $calc['total'], 'updated_at' => $ahora,
            ];
            $folio = trim((string) ($d['doc_folio'] ?? ''));
            if ($folio !== $pedido->documento_folio && Schema::hasColumn('pedido_encabezados', 'documento_folio')) {
                $enc['documento_folio'] = $folio !== '' ? mb_substr($folio, 0, 30) : null;
                $enc['documento_tipo'] = $folio !== '' && in_array($d['doc_tipo'] ?? '', ['boleta', 'factura'], true) ? $d['doc_tipo'] : null;
                $enc['documento_origen'] = $folio !== '' ? 'manual' : null;
            } elseif ($folio !== '' && ($d['doc_tipo'] ?? '') !== $pedido->documento_tipo && in_array($d['doc_tipo'] ?? '', ['boleta', 'factura'], true)) {
                $enc['documento_tipo'] = $d['doc_tipo'];
            }
            DB::table('pedido_encabezados')->where('id', $pedidoId)->update($enc);

            // ---------- pagos (un solo pago vigente: sigue al total y al medio del pedido)
            if ($pago) {
                DB::table('pagos')->where('id', $pago->id)->update(['monto' => $calc['total'], 'medio_pago' => $d['medio'], 'updated_at' => $ahora]);
            }

            DB::table('pedido_modificaciones')->insert([
                'pedido_id' => $pedidoId, 'user_id' => $userId, 'motivo' => mb_substr($motivo, 0, 255),
                'antes' => json_encode($antes, JSON_UNESCAPED_UNICODE), 'despues' => json_encode(self::foto($pedidoId), JSON_UNESCAPED_UNICODE),
                'created_at' => $ahora, 'updated_at' => $ahora,
            ]);

            return ['total' => $calc['total'], 'total_anterior' => (int) $pedido->total, 'desconciliada' => $desconciliada];
        });
    }

    /** Estado del pedido (encabezado, líneas y pago) para el registro de cambios. */
    private static function foto(int $pedidoId): array
    {
        $e = DB::table('pedido_encabezados')->where('id', $pedidoId)->first(['tipo_entrega', 'medio_pago', 'cantidad', 'subtotal', 'descuento', 'total', 'documento_tipo', 'documento_folio']);
        $l = DB::table('pedido_productos')->where('pedido_id', $pedidoId)->orderBy('id')->get(['id', 'subproducto_id', 'cantidad', 'subtotal', 'descuento', 'total']);
        $p = self::pagos($pedidoId)->first(['id', 'medio_pago', 'monto']);

        return ['encabezado' => $e, 'lineas' => $l, 'pago' => $p];
    }

    /** Historial de modificaciones del pedido. */
    public static function historial(int $pedidoId)
    {
        return DB::table('pedido_modificaciones as m')->leftJoin('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.pedido_id', $pedidoId)->orderByDesc('m.id')->limit(20)
            ->get(['m.id', 'm.motivo', 'm.antes', 'm.despues', 'm.created_at', 'u.name', 'u.lastname']);
    }
}
