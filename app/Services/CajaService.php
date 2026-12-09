<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\CajaMovimiento;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Turnos de caja: apertura, movimientos de efectivo, cierre con cuadratura y consultas para los reportes.
 * Los errores de negocio se lanzan como DomainException con un mensaje listo para mostrar al usuario.
 */
class CajaService
{
    /* ------------------------------------------------------------------ */
    /*  Consultas                                                          */
    /* ------------------------------------------------------------------ */

    public function abiertaDe(int $userId): ?Caja
    {
        return Caja::where('usuario_abierta', $userId)->first();
    }

    /** Caja abierta del usuario, bloqueada hasta el final de la transacción en curso (úsala dentro de DB::transaction). */
    public function cajaParaVenta(int $userId): Caja
    {
        $caja = Caja::where('usuario_abierta', $userId)->lockForUpdate()->first();
        if (!$caja) {
            throw new DomainException('Debes abrir una caja antes de registrar ventas.');
        }

        return $caja;
    }

    /** @return array<string,int> ventas cobradas por medio de pago */
    public function ventasPorMedio(int $cajaId): array
    {
        return DB::table('pagos')
            ->where('caja_id', $cajaId)
            ->where('estado_id', config('caja.estado_pagado'))
            ->selectRaw('medio_pago, SUM(monto) AS total')
            ->groupBy('medio_pago')
            ->pluck('total', 'medio_pago')
            ->map(fn ($v) => (int) round($v))
            ->all();
    }

    /** @return array{retiro:int,gasto:int,ingreso:int} */
    public function movimientosPorTipo(int $cajaId): array
    {
        $r = DB::table('caja_movimientos')->where('caja_id', $cajaId)
            ->selectRaw('tipo, SUM(monto) AS total')->groupBy('tipo')->pluck('total', 'tipo');

        return ['retiro' => (int) ($r['retiro'] ?? 0), 'gasto' => (int) ($r['gasto'] ?? 0), 'ingreso' => (int) ($r['ingreso'] ?? 0)];
    }

    /** @return array{n_ventas:int,descuentos:int} */
    public function conteoVentas(int $cajaId): array
    {
        $r = DB::table('pedido_encabezados')->where('caja_id', $cajaId)->where('estado_id', config('caja.estado_pagado'))
            ->selectRaw('COUNT(*) AS n, COALESCE(SUM(descuento), 0) AS d')->first();

        return ['n_ventas' => (int) $r->n, 'descuentos' => (int) round($r->d)];
    }

    /**
     * Estado de una caja. Abierta: calculado en vivo. Cerrada: la foto guardada al cerrar.
     *
     * @param array<string,mixed>|null $declarado montos contados (solo para previsualizar un cierre)
     * @return array{cuadratura:array,n_ventas:int,descuentos:int}
     */
    public function resumen(Caja $caja, ?array $declarado = null): array
    {
        if (!$caja->estaAbierta() && is_array($caja->cierre)) {
            return $caja->cierre;
        }

        $cuadratura = CajaCuadratura::calcular(
            (int) $caja->monto_inicial,
            $this->ventasPorMedio($caja->id),
            $this->movimientosPorTipo($caja->id),
            $declarado,
            config('caja.medios'),
        );

        return $this->conteoVentas($caja->id) + ['cuadratura' => $cuadratura];
    }

    public function efectivoDisponible(Caja $caja): int
    {
        return CajaCuadratura::efectivoDisponible((int) $caja->monto_inicial, $this->ventasPorMedio($caja->id), $this->movimientosPorTipo($caja->id));
    }

    /** Ventas (también las anuladas) registradas en la caja, más recientes primero. */
    public function ventasDelTurno(int $cajaId, int $limite = 100): Collection
    {
        return DB::table('pedido_encabezados as e')
            ->leftJoin('users as c', 'c.id', '=', 'e.cliente_id')
            ->where('e.caja_id', $cajaId)
            ->orderByDesc('e.id')->limit($limite)
            ->get(['e.id', 'e.created_at', 'e.medio_pago', 'e.cantidad', 'e.total', 'e.estado_id', 'e.anulado_motivo', 'c.name', 'c.lastname']);
    }

    /* ------------------------------------------------------------------ */
    /*  Acciones                                                           */
    /* ------------------------------------------------------------------ */

    public function abrir(int $userId, int $montoInicial, ?string $nota = null): Caja
    {
        if ($montoInicial < 0 || $montoInicial > 100000000) {
            throw new DomainException('El efectivo inicial debe ser un monto entre $0 y $100.000.000.');
        }

        return DB::transaction(function () use ($userId, $montoInicial, $nota) {
            $abierta = Caja::where('usuario_abierta', $userId)->first();
            if ($abierta) {
                throw new DomainException("Ya tienes la caja N° {$abierta->id} abierta. Ciérrala antes de abrir otra.");
            }

            try {
                return Caja::create([
                    'user_id'         => $userId,
                    'usuario_abierta' => $userId,
                    'estado'          => 'abierta',
                    'abierta_at'      => now(),
                    'monto_inicial'   => $montoInicial,
                    'nota_apertura'   => $nota ? mb_substr(trim($nota), 0, 255) : null,
                ]);
            } catch (QueryException $e) { // dos clics simultáneos: el índice único lo impide
                throw new DomainException('Ya tienes una caja abierta.');
            }
        });
    }

    public function registrarMovimiento(int $cajaId, int $userId, string $tipo, int $monto, string $motivo, ?string $detalle = null): CajaMovimiento
    {
        if (!array_key_exists($tipo, config('caja.movimientos'))) {
            throw new DomainException('Tipo de movimiento no válido.');
        }
        if ($monto <= 0 || $monto > 100000000) {
            throw new DomainException('El monto debe ser mayor que cero.');
        }
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw new DomainException('Indica el motivo.');
        }

        return DB::transaction(function () use ($cajaId, $userId, $tipo, $monto, $motivo, $detalle) {
            $caja = Caja::lockForUpdate()->findOrFail($cajaId);
            $this->exigirResponsableAbierta($caja, $userId);

            if (in_array($tipo, ['retiro', 'gasto'], true)) {
                $disponible = $this->efectivoDisponible($caja);
                if ($monto > $disponible) {
                    throw new DomainException('El efectivo disponible en caja es $' . number_format($disponible, 0, ',', '.') . ': no puedes sacar $' . number_format($monto, 0, ',', '.') . '.');
                }
            }

            return CajaMovimiento::create([
                'caja_id' => $caja->id,
                'tipo'    => $tipo,
                'monto'   => $monto,
                'motivo'  => mb_substr($motivo, 0, 120),
                'detalle' => $detalle ? mb_substr(trim($detalle), 0, 255) : null,
                'user_id' => $userId,
            ]);
        });
    }

    /**
     * Cierra la caja aceptando la cuadratura. Si hay faltantes o sobrantes en algún medio de pago se exige una nota.
     *
     * @param array<string,mixed> $declarado monto contado por medio de pago
     */
    public function cerrar(int $cajaId, int $userId, array $declarado, ?string $nota = null, ?array $conteo = null): Caja
    {
        // Conteo de billetes y monedas (opcional): si se usa, el efectivo declarado es exactamente su total
        $arqueo = self::normalizarConteo($conteo);
        if ($arqueo) {
            $declarado['efectivo'] = $arqueo['total'];
        }

        return DB::transaction(function () use ($cajaId, $userId, $declarado, $nota, $arqueo) {
            $caja = Caja::lockForUpdate()->findOrFail($cajaId);
            $this->exigirResponsableAbierta($caja, $userId);

            $r = $this->resumen($caja, $declarado);
            $c = $r['cuadratura'];

            if (!$c['completo']) {
                throw new DomainException('Declara el monto contado de todos los medios de pago (puede ser $0).');
            }
            foreach ($declarado as $v) {
                if (is_numeric($v) && (float) $v < 0) {
                    throw new DomainException('Los montos declarados no pueden ser negativos.');
                }
            }
            $t = $c['totales'];
            $nota = $nota !== null ? trim($nota) : null;
            if (($t['faltante'] > 0 || $t['sobrante'] > 0) && mb_strlen((string) $nota) < 5) {
                throw new DomainException('Hay diferencias en la cuadratura: explica el motivo en la nota para aceptar el cierre.');
            }

            $caja->update([
                'estado'           => 'cerrada',
                'usuario_abierta'  => null,
                'cerrada_at'       => now(),
                'cerrada_por'      => $userId,
                'n_ventas'         => $r['n_ventas'],
                'total_ventas'     => $t['ventas'],
                'total_descuentos' => $r['descuentos'],
                'total_ingresos'   => $t['ingresos'],
                'total_retiros'    => $t['retiros'],
                'total_gastos'     => $t['gastos'],
                'total_esperado'   => $t['esperado'],
                'total_declarado'  => $t['declarado'],
                'total_faltante'   => $t['faltante'],
                'total_sobrante'   => $t['sobrante'],
                'cierre'           => $arqueo ? $r + ['arqueo' => $arqueo] : $r,
                'nota_cierre'      => $nota ? mb_substr($nota, 0, 500) : null,
            ]);

            return $caja->refresh();
        });
    }

    /**
     * Valida el conteo contra las denominaciones vigentes y calcula subtotales y total.
     * Devuelve null si no se contó nada.
     *
     * @param array<int|string,mixed>|null $conteo cantidad por denominación
     * @return array{detalle:array<int,array{valor:int,tipo:string,cantidad:int,subtotal:int}>,total:int}|null
     */
    public static function normalizarConteo(?array $conteo): ?array
    {
        if (!$conteo) {
            return null;
        }
        $detalle = [];
        $total = 0;
        $hay = false;
        foreach ((array) config('caja.denominaciones', []) as $d) {
            $raw = $conteo[$d['valor']] ?? $conteo[(string) $d['valor']] ?? 0;
            $cant = is_numeric($raw) ? max(0, (int) $raw) : 0;
            $hay = $hay || $cant > 0;
            $sub = $cant * (int) $d['valor'];
            $total += $sub;
            $detalle[] = ['valor' => (int) $d['valor'], 'tipo' => (string) $d['tipo'], 'cantidad' => $cant, 'subtotal' => $sub];
        }

        return $hay ? ['detalle' => $detalle, 'total' => $total] : null;
    }

    /** Anula una venta de la caja abierta (deja de contar en la cuadratura y el stock la libera). */
    public function anularVenta(int $cajaId, int $userId, int $pedidoId, string $motivo): void
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 5) {
            throw new DomainException('Indica el motivo de la anulación.');
        }

        DB::transaction(function () use ($cajaId, $userId, $pedidoId, $motivo) {
            $caja = Caja::lockForUpdate()->findOrFail($cajaId);
            $this->exigirResponsableAbierta($caja, $userId);

            $pedido = DB::table('pedido_encabezados')->where('id', $pedidoId)->where('caja_id', $caja->id)->lockForUpdate()->first();
            if (!$pedido) {
                throw new DomainException('La venta no pertenece a esta caja.');
            }
            if ((int) $pedido->estado_id !== (int) config('caja.estado_pagado')) {
                throw new DomainException('La venta ya está anulada.');
            }

            $anulado = (int) config('caja.estado_anulado');
            $ahora = now();
            DB::table('pedido_encabezados')->where('id', $pedidoId)->update([
                'estado_id' => $anulado, 'anulado_motivo' => mb_substr($motivo, 0, 200), 'anulado_por' => $userId, 'anulado_at' => $ahora, 'updated_at' => $ahora,
            ]);
            DB::table('pedido_productos')->where('pedido_id', $pedidoId)->update(['estado_id' => $anulado, 'updated_at' => $ahora]);
            DB::table('pagos')->where('pedido_id', $pedidoId)->update(['estado_id' => $anulado, 'updated_at' => $ahora]);
        });
    }

    /**
     * Reabre una caja cerrada para seguir registrando ventas; al cerrarla de nuevo se genera una cuadratura nueva.
     * Vuelve a quedar abierta a nombre de su responsable original. El cierre anterior (y la aprobación, si la había)
     * se guarda en caja_reaperturas.
     */
    public function reabrir(int $cajaId, int $adminId, string $motivo): Caja
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 5) {
            throw new DomainException('Indica el motivo de la reapertura (mínimo 5 caracteres).');
        }

        return DB::transaction(function () use ($cajaId, $adminId, $motivo) {
            $caja = Caja::lockForUpdate()->findOrFail($cajaId);
            if ($caja->estaAbierta()) {
                throw new DomainException("La caja N° {$caja->id} ya está abierta.");
            }
            $otra = Caja::where('usuario_abierta', $caja->user_id)->first();
            if ($otra) {
                throw new DomainException("El responsable de la caja N° {$caja->id} ya tiene abierta la caja N° {$otra->id}. Ciérrala antes de reabrir esta.");
            }

            DB::table('caja_reaperturas')->insert([
                'caja_id' => $caja->id, 'user_id' => $adminId, 'motivo' => mb_substr($motivo, 0, 255),
                'estaba_aprobada' => (bool) $caja->aprobada_at,
                'cierre_anterior' => json_encode($caja->only([
                    'cerrada_at', 'cerrada_por', 'n_ventas', 'total_ventas', 'total_descuentos', 'total_ingresos', 'total_retiros', 'total_gastos',
                    'total_esperado', 'total_declarado', 'total_faltante', 'total_sobrante', 'cierre', 'nota_cierre', 'aprobada_por', 'aprobada_at', 'nota_aprobacion',
                ]), JSON_UNESCAPED_UNICODE),
                'cerrada_original_at' => $caja->cerrada_at, 'created_at' => now(), 'updated_at' => now(),
            ]);

            try {
                $caja->update([
                    'estado' => 'abierta', 'usuario_abierta' => $caja->user_id, 'cerrada_at' => null, 'cerrada_por' => null,
                    'n_ventas' => null, 'total_ventas' => null, 'total_descuentos' => null, 'total_ingresos' => null, 'total_retiros' => null,
                    'total_gastos' => null, 'total_esperado' => null, 'total_declarado' => null, 'total_faltante' => null, 'total_sobrante' => null,
                    'cierre' => null, 'nota_cierre' => null, 'aprobada_por' => null, 'aprobada_at' => null, 'nota_aprobacion' => null,
                ]);
            } catch (QueryException) {
                throw new DomainException('El responsable ya tiene otra caja abierta.');
            }

            return $caja->refresh();
        });
    }

    public function aprobar(int $cajaId, int $adminId, ?string $nota = null): Caja
    {
        return DB::transaction(function () use ($cajaId, $adminId, $nota) {
            $caja = Caja::lockForUpdate()->findOrFail($cajaId);
            if ($caja->estaAbierta()) {
                throw new DomainException('Solo se puede aprobar una caja cerrada.');
            }
            if ($caja->aprobada_at) {
                throw new DomainException('La caja ya fue aprobada.');
            }
            $caja->update(['aprobada_por' => $adminId, 'aprobada_at' => now(), 'nota_aprobacion' => $nota ? mb_substr(trim($nota), 0, 255) : null]);

            return $caja;
        });
    }

    private function exigirResponsableAbierta(Caja $caja, int $userId): void
    {
        if (!$caja->estaAbierta()) {
            throw new DomainException("La caja N° {$caja->id} ya está cerrada.");
        }
        if ((int) $caja->user_id !== $userId) {
            throw new DomainException('Solo el responsable de la caja puede hacer esta operación.');
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Listado y reportes                                                 */
    /* ------------------------------------------------------------------ */

    /** @param array{desde?:?string,hasta?:?string,user_id?:?int,estado?:?string} $f */
    public function consulta(array $f, ?int $soloUserId = null): Builder
    {
        return Caja::with('responsable')
            ->when($soloUserId, fn ($q) => $q->where('user_id', $soloUserId))
            ->when(!empty($f['user_id']) && !$soloUserId, fn ($q) => $q->where('user_id', (int) $f['user_id']))
            ->when(!empty($f['estado']), fn ($q) => $q->where('estado', $f['estado']))
            ->when(!empty($f['desde']), fn ($q) => $q->where('abierta_at', '>=', $f['desde'] . ' 00:00:00'))
            ->when(!empty($f['hasta']), fn ($q) => $q->where('abierta_at', '<=', $f['hasta'] . ' 23:59:59'))
            ->orderByDesc('id');
    }

    /**
     * Filas normalizadas para la grilla, el PDF y el Excel.
     *
     * @param iterable<Caja> $cajas
     * @return array<int,array<string,mixed>>
     */
    public function filas(iterable $cajas): array
    {
        $filas = [];
        foreach ($cajas as $c) {
            $r = $this->resumen($c);
            $t = $r['cuadratura']['totales'];
            $abierta = $c->estaAbierta();

            $filas[] = [
                'caja'        => $c,
                'folio'       => $c->id,
                'responsable' => trim(($c->responsable?->name ?? '') . ' ' . ($c->responsable?->lastname ?? '')) ?: '—',
                'estado'      => $c->estado,
                'abierta_at'  => $c->abierta_at,
                'cerrada_at'  => $c->cerrada_at,
                'aprobada'    => (bool) $c->aprobada_at,
                'inicial'     => (int) $c->monto_inicial,
                'n_ventas'    => (int) $r['n_ventas'],
                'ventas'      => (int) $t['ventas'],
                'descuentos'  => (int) $r['descuentos'],
                'ingresos'    => (int) $t['ingresos'],
                'retiros'     => (int) $t['retiros'],
                'gastos'      => (int) $t['gastos'],
                'esperado'    => (int) $t['esperado'],
                'declarado'   => $abierta ? null : (int) $t['declarado'],
                'faltante'    => $abierta ? null : (int) $t['faltante'],
                'sobrante'    => $abierta ? null : (int) $t['sobrante'],
                'medios'      => $r['cuadratura']['medios'],
                'nota_cierre' => $c->nota_cierre,
                'antigua'     => $abierta && $c->abierta_at && $c->abierta_at->toDateString() < Carbon::today()->toDateString(),
            ];
        }

        return $filas;
    }

    /** Totales de una lista de filas (para la fila final de la grilla y los reportes). */
    public function totalesFilas(array $filas): array
    {
        $t = ['n_ventas' => 0, 'ventas' => 0, 'descuentos' => 0, 'ingresos' => 0, 'retiros' => 0, 'gastos' => 0, 'faltante' => 0, 'sobrante' => 0];
        $porMedio = [];
        foreach ($filas as $f) {
            foreach ($t as $k => $_) {
                $t[$k] += (int) ($f[$k] ?? 0);
            }
            foreach ($f['medios'] as $m => $d) {
                $porMedio[$m] = ($porMedio[$m] ?? 0) + $d['ventas'];
            }
        }

        return $t + ['por_medio' => $porMedio];
    }
}
