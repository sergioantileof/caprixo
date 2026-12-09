<?php

namespace App\Services\Haulmer;

use App\Models\HaulmerAjuste;
use App\Models\HaulmerTransaccion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;

/** Lee la API de Haulmer de cada máquina declarada, guarda las transacciones y concilia con la caja. */
class HaulmerSincronizador
{
    /** ¿Corresponde ejecutar ahora según el horario configurado? */
    public static function dentroDeHorario(?Carbon $ahora = null): bool
    {
        $h = HaulmerAjuste::horario();
        $ahora ??= now();
        if (!$h['activo'] || !in_array($ahora->dayOfWeekIso, $h['dias'], true)) {
            return false;
        }
        $hm = $ahora->format('H:i');

        return $hm >= $h['inicio'] && $hm <= $h['fin'];
    }

    /**
     * @return array{nuevas:int,actualizadas:int,conciliadas:int,errores:array<int,string>}
     */
    public static function ejecutar(?string $desde = null, ?string $hasta = null, ?callable $progreso = null): array
    {
        $r = ['nuevas' => 0, 'actualizadas' => 0, 'conciliadas' => 0, 'errores' => []];

        $lock = Cache::lock('haulmer-sincronizar', 7200);
        if (!$lock->get()) {
            $r['errores'][] = 'Ya hay una sincronización en curso.';

            return $r;
        }

        try {
            HaulmerAjuste::guardar('sync_en_curso', 1);
            $hasta = $hasta ?: now()->toDateString();
            $desde = $desde ?: now()->subDays(max(0, (int) config('haulmer.ventana_dias', 2) - 1))->toDateString();
            if ($desde > $hasta) {
                [$desde, $hasta] = [$hasta, $desde];
            }

            $series = (array) config('haulmer.series', []);
            if (!$series) {
                $r['errores'][] = 'No hay máquinas declaradas (HAULMER_SERIES).';
            }

            foreach ($series as $serie => $nombre) {
                try {
                    foreach (self::tramos($desde, $hasta) as [$d, $h]) {
                        $pag = 1;
                        do {
                            $res = HaulmerClient::pagina((string) $serie, $d, $h, $pag);
                            foreach ($res['reports'] as $rep) {
                                self::guardar((string) $serie, (string) $nombre, (array) $rep) ? $r['nuevas']++ : $r['actualizadas']++;
                            }
                            $msg = "{$nombre}: {$d} a {$h}, página {$pag} de " . max(1, $res['totalPages']) . " · {$r['nuevas']} nuevas, {$r['actualizadas']} ya existentes";
                            HaulmerAjuste::guardar('sync_progreso', $msg);
                            if ($progreso) {
                                $progreso($msg);
                            }
                            $pag++;
                        } while ($pag <= $res['totalPages'] && $pag <= 500);
                    }
                } catch (Throwable $e) {
                    $r['errores'][] = "{$nombre} ({$serie}): " . $e->getMessage();
                }
            }

            // Autocorrección: fechas a hora local y sin duplicados (también limpia lo que escriba un proceso con código antiguo)
            try {
                HaulmerReparador::ejecutar(false, now()->subDays(5)->toDateTimeString());
            } catch (Throwable $e) {
                report($e);
            }

            // Concilia todo el rango leído (y, como mínimo, los últimos días configurados)
            $concDesde = min($desde, now()->subDays((int) config('haulmer.conciliacion.dias_atras', 7))->toDateString());
            HaulmerAjuste::guardar('sync_progreso', 'Conciliando con las ventas de caja…');
            $progreso && $progreso('Conciliando con las ventas de caja…');
            $r['conciliadas'] = HaulmerConciliador::conciliar($concDesde, $hasta)['conciliadas'];
        } catch (Throwable $e) {
            $r['errores'][] = $e->getMessage();
            report($e);
        } finally {
            HaulmerAjuste::guardar('sync_en_curso', 0);
            HaulmerAjuste::guardar('sync_progreso', '');
            HaulmerAjuste::guardar('ultima_sync_at', now()->toDateTimeString());
            HaulmerAjuste::guardar('ultima_sync_estado', $r['errores'] ? 'con_errores' : 'ok');
            HaulmerAjuste::guardar('ultima_sync_mensaje', $r['errores']
                ? implode(' | ', $r['errores'])
                : "{$r['nuevas']} nuevas, {$r['actualizadas']} ya existentes (sin duplicar), {$r['conciliadas']} conciliadas");
            $lock->release();
        }

        return $r;
    }

    /** Divide el rango en tramos que acepta la API (máximo un mes). */
    private static function tramos(string $desde, string $hasta): array
    {
        $max = max(1, (int) config('haulmer.max_dias_consulta', 28));
        $out = [];
        $ini = Carbon::parse($desde)->startOfDay();
        $fin = Carbon::parse($hasta)->startOfDay();
        while ($ini <= $fin) {
            $fTramo = $ini->copy()->addDays($max - 1);
            if ($fTramo > $fin) {
                $fTramo = $fin->copy();
            }
            $out[] = [$ini->toDateString(), $fTramo->toDateString()];
            $ini = $fTramo->copy()->addDay();
        }

        return $out;
    }

    /** Guarda o actualiza una transacción. Devuelve true si es nueva. La conciliación ya hecha no se toca. */
    private static function guardar(string $serie, string $maquina, array $rep): bool
    {
        $tipo = strtoupper((string) ($rep['typeTransaction'] ?? ''));
        $medio = match (true) {
            str_contains($tipo, 'DEBIT') => 'debito',
            str_contains($tipo, 'CREDIT') => 'credito',
            str_contains($tipo, 'CASH') => 'efectivo',
            default => 'otro',
        };
        $fecha = self::fechaLocal($rep['paymentDataTime'] ?? null);
        // Una venta no puede ser del futuro (la API a veces entrega medianoche del día siguiente): se usa la hora en que se leyó
        $futura = self::esFutura($fecha);
        if ($futura) {
            $fecha = now()->format('Y-m-d H:i:s');
        }
        $monto = (float) ($rep['amount'] ?? 0);
        $extra = (array) ($rep['extraData'] ?? []);
        $abonos = array_values((array) ($rep['reconciliations'] ?? []));
        $fechasAbono = array_filter(array_map(fn ($a) => trim((string) ($a['paymentDate'] ?? '')), $abonos));

        // Identidad estable de la venta: NO incluye la fecha (la API puede devolverla distinta entre lecturas)
        $sale = trim((string) ($rep['saleId'] ?? ''));
        $sec = trim((string) ($rep['sequenceNumber'] ?? ''));
        $montoTxt = number_format($monto, 2, '.', '');
        $clave = self::claveDe($serie, $sale, $sec, $fecha, $montoTxt, $tipo);

        $t = HaulmerTransaccion::where('clave', $clave)->first();
        if (!$t && ($sale !== '' || $sec !== '')) {
            // Adopta filas cargadas antes con la clave antigua (que incluía la fecha) para no duplicarlas
            $t = HaulmerTransaccion::where('serie', $serie)->where('monto', $monto)->where('tipo', $tipo ?: null)
                ->when($sale !== '', fn ($q) => $q->where('sale_id', $sale), fn ($q) => $q->whereNull('sale_id'))
                ->when($sec !== '', fn ($q) => $q->where('secuencia', $sec), fn ($q) => $q->whereNull('secuencia'))
                ->orderByRaw("CASE WHEN conciliacion = 'pendiente' THEN 1 ELSE 0 END")->orderBy('id')->first();
        }
        $t ??= new HaulmerTransaccion();
        if ($futura && $t->exists && $t->fecha_pago && !self::esFutura($t->fecha_pago->format('Y-m-d H:i:s'))) {
            $fecha = $t->fecha_pago->format('Y-m-d H:i:s');   // conserva la hora con que se vio la primera vez
        }
        $t->clave = $clave;
        $nueva = !$t->exists;
        $t->fill([
            'serie' => $serie, 'maquina' => $maquina,
            'sale_id' => $rep['saleId'] ?? null, 'secuencia' => $rep['sequenceNumber'] ?? null,
            'estado' => $rep['status'] ?? null, 'monto' => $monto, 'moneda' => $rep['currency'] ?? 'CLP',
            'tipo' => $tipo ?: null, 'medio' => $medio, 'fecha_pago' => $fecha,
            'comision' => (float) ($extra['amountCommission'] ?? 0),
            'monto_sin_comision' => isset($extra['amountWithoutCommission']) ? (float) $extra['amountWithoutCommission'] : null,
            'abono_fecha' => $fechasAbono ? max($fechasAbono) : null,
            'items' => $extra['items'] ?? [], 'abonos' => $abonos, 'bruto' => $rep,
        ]);
        $t->save();

        return $nueva;
    }

    /** ¿La fecha (hora local) está en el futuro? Se tolera un margen de 10 minutos. */
    public static function esFutura(string $fechaLocal): bool
    {
        return Carbon::parse($fechaLocal, (string) config('app.timezone', 'America/Santiago'))->gt(Carbon::now((string) config('app.timezone', 'America/Santiago'))->addMinutes(10));
    }

    /** Clave única de la transacción. Con saleId o secuencia no usa la fecha; sin ellos, sí. */
    public static function claveDe(string $serie, string $sale, string $sec, string $fecha, string $monto, string $tipo): string
    {
        return sha1(implode('|', [$serie, $sale, $sec, ($sale === '' && $sec === '') ? $fecha : '', $monto, $tipo]));
    }

    /**
     * Fecha de la API a hora local (zona de la aplicación). Si trae zona (Z, +00:00) se respeta;
     * si no, se interpreta en config('haulmer.zona_api') (por defecto UTC) y se convierte.
     */
    public static function fechaLocal(?string $valor): string
    {
        $local = (string) config('app.timezone', 'America/Santiago');
        $valor = trim((string) $valor);
        if ($valor === '') {
            return Carbon::now($local)->format('Y-m-d H:i:s');
        }
        $zona = preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $valor) ? null : (string) config('haulmer.zona_api', 'UTC');

        return ($zona ? Carbon::parse($valor, $zona) : Carbon::parse($valor))->setTimezone($local)->format('Y-m-d H:i:s');
    }
}
