<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['clave', 'serie', 'maquina', 'sale_id', 'secuencia', 'estado', 'monto', 'moneda', 'tipo', 'medio', 'fecha_pago', 'comision',
    'monto_sin_comision', 'abono_fecha', 'items', 'abonos', 'bruto', 'conciliacion', 'pedido_id', 'pago_id', 'diferencia_minutos',
    'conciliada_at', 'conciliada_por', 'documento_tipo', 'documento_folio', 'observacion', 'medio_caja_original'])]
class HaulmerTransaccion extends Model
{
    protected $table = 'haulmer_transacciones';

    public const MEDIOS = ['debito' => 'Débito', 'credito' => 'Crédito', 'efectivo' => 'Efectivo', 'otro' => 'Otro'];
    public const CONCILIACION = ['pendiente' => 'Pendiente', 'automatica' => 'Conciliada', 'manual' => 'Conciliada (manual)', 'ignorada' => 'Ignorada'];

    protected function casts(): array
    {
        return [
            'fecha_pago'    => 'datetime',
            'conciliada_at' => 'datetime',
            'abono_fecha'   => 'date',
            'items'         => 'array',
            'abonos'        => 'array',
            'bruto'         => 'array',
            'monto'         => 'float',
            'comision'      => 'float',
            'monto_sin_comision' => 'float',
        ];
    }

    /** Transacción cobrada correctamente (las anuladas o rechazadas no suman en los indicadores). */
    public function completada(): bool
    {
        return strtolower((string) $this->estado) === 'completed';
    }

    public function conciliada(): bool
    {
        return in_array($this->conciliacion, ['automatica', 'manual'], true);
    }
}
