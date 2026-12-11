<?php

namespace App\Services\Gastos;

use App\Models\FacturaCarga;
use DomainException;
use Illuminate\Support\Carbon;

/** Registra (o omite) en App Gastos el gasto de una factura ya aprobada. */
class GastoFacturaService
{
    /** Lo que el usuario puede elegir; sirve también para reintentar. */
    public static function datosPorDefecto(): array
    {
        $d = (array) config('gastos.defecto');

        return [
            'accion' => config('gastos.accion_defecto'), 'tipo_gasto_id' => (int) ($d['tipo_gasto_id'] ?? 0) ?: null,
            'categoria_gasto_id' => (int) ($d['categoria_gasto_id'] ?? 0) ?: null, 'medio_pago_id' => (int) ($d['medio_pago_id'] ?? 0) ?: null,
            'plazo' => 1, 'dia_vence' => null, 'periodo_inicio' => null, 'descripcion' => null,
        ];
    }

    /** Errores de los datos elegidos (vacío si están completos). */
    public static function validar(array $d): array
    {
        $e = [];
        foreach (['tipo_gasto_id' => 'el tipo de gasto', 'categoria_gasto_id' => 'la categoría', 'medio_pago_id' => 'el medio de pago'] as $k => $n) {
            if (empty($d[$k])) {
                $e[] = "Selecciona {$n} del gasto.";
            }
        }
        $plazo = (int) ($d['plazo'] ?? 1);
        if ($plazo < 1 || $plazo > 120) {
            $e[] = 'El plazo del gasto debe estar entre 1 y 120 cuotas.';
        }

        return $e;
    }

    /** Descripción por defecto: «Factura 1234 · Proveedor» (máx. 70 caracteres). */
    public static function descripcion(FacturaCarga $c): string
    {
        $tipo = FacturaCarga::TIPOS_DOCUMENTO[$c->tipo_documento] ?? 'Documento';
        $base = trim($tipo . ' ' . $c->numero_documento . ' · ' . $c->proveedor_nombre);

        return mb_substr($base, 0, 70);
    }

    /**
     * Envía el gasto. Guarda el resultado en la factura y nunca lanza: devuelve [ok, mensaje].
     *
     * @return array{0:bool,1:string}
     */
    public static function registrar(FacturaCarga $c, array $d): array
    {
        $c->forceFill(['gasto_datos' => $d])->save();
        try {
            if ($errores = self::validar($d)) {
                throw new DomainException(implode(' ', $errores));
            }
            $fecha = Carbon::parse($c->fecha_documento);
            $r = GastosClient::crearGasto([
                'referencia'         => 'caprixo:factura-carga:' . $c->id,
                'descripcion'        => mb_substr(trim((string) ($d['descripcion'] ?: self::descripcion($c))), 0, 70),
                'total'              => (int) $c->total,
                'fecha'              => $fecha->toDateString(),
                'periodo_inicio'     => substr((string) ($d['periodo_inicio'] ?: $fecha->format('Y-m')), 0, 7) . '-01',
                'plazo'              => (int) ($d['plazo'] ?? 1),
                'dia_vence'          => (int) ($d['dia_vence'] ?: $fecha->day),
                'tipo_gasto_id'      => (int) $d['tipo_gasto_id'],
                'categoria_gasto_id' => (int) $d['categoria_gasto_id'],
                'medio_pago_id'      => (int) $d['medio_pago_id'],
                'proveedor_nombre'   => (string) $c->proveedor_nombre,
            ]);
            $c->forceFill(['gasto_estado' => 'enviado', 'gasto_id' => $r['id'], 'gasto_error' => null, 'gasto_at' => now()])->save();

            return [true, 'Gasto ' . ($r['creado'] ? 'registrado' : 'ya estaba registrado') . " en App Gastos (N° {$r['id']})."];
        } catch (DomainException $e) {
            $c->forceFill(['gasto_estado' => 'error', 'gasto_error' => mb_substr($e->getMessage(), 0, 500), 'gasto_at' => now()])->save();

            return [false, $e->getMessage()];
        }
    }

    public static function omitir(FacturaCarga $c): void
    {
        $c->forceFill(['gasto_estado' => 'omitido', 'gasto_error' => null, 'gasto_at' => now()])->save();
    }
}
