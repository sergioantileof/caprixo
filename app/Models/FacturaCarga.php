<?php

namespace App\Models;

use App\Services\RutService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'archivo_path', 'archivo_nombre', 'archivo_mime', 'archivo_bytes', 'archivo_hash',
    'estado', 'intentos', 'error_mensaje', 'procesando_desde', 'procesada_at', 'duracion_ms', 'modelo', 'tokens_entrada', 'tokens_salida',
    'proveedor_rut', 'proveedor_dv', 'proveedor_nombre', 'proveedor_id', 'tipo_documento', 'numero_documento', 'fecha_documento', 'medio_pago',
    'neto', 'exento', 'iva', 'otros_impuestos', 'descuento', 'total', 'confianza', 'advertencias', 'respuesta_ia',
    'compra_id', 'aprobada_por', 'aprobada_at', 'rechazo_motivo',
    'gasto_estado', 'gasto_id', 'gasto_error', 'gasto_at', 'gasto_datos',
])]
class FacturaCarga extends Model
{
    protected $table = 'facturas_cargas';

    public const EN_COLA = 'en_cola';
    public const PROCESANDO = 'procesando';
    public const POR_REVISAR = 'por_revisar';
    public const APROBADA = 'aprobada';
    public const RECHAZADA = 'rechazada';
    public const ERROR = 'error';

    public const ESTADOS = [
        self::EN_COLA     => 'En cola',
        self::PROCESANDO  => 'Transcribiendo',
        self::POR_REVISAR => 'Por revisar',
        self::APROBADA    => 'Aprobada',
        self::RECHAZADA   => 'Rechazada',
        self::ERROR       => 'Con error',
    ];

    public const TIPOS_DOCUMENTO = [
        'factura'        => 'Factura',
        'factura_exenta' => 'Factura exenta',
        'boleta'         => 'Boleta',
        'voucher'        => 'Voucher / comprobante de pago',
        'guia_despacho'  => 'Guía de despacho',
        'nota_credito'   => 'Nota de crédito',
    ];

    protected function casts(): array
    {
        return [
            'fecha_documento'  => 'date',
            'procesando_desde' => 'datetime',
            'procesada_at'     => 'datetime',
            'aprobada_at'      => 'datetime',
            'advertencias'     => 'array',
            'respuesta_ia'     => 'array',
            'gasto_datos'      => 'array',
            'gasto_at'         => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(FacturaCargaItem::class, 'carga_id')->orderBy('linea');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(FacturaCargaLog::class, 'carga_id')->orderBy('id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(ComprasEncabezado::class, 'compra_id');
    }

    public function esPdf(): bool
    {
        return $this->archivo_mime === 'application/pdf';
    }

    public function rutFormateado(): ?string
    {
        return $this->proveedor_rut && (string) $this->proveedor_dv !== '' ? RutService::formatear((int) $this->proveedor_rut, $this->proveedor_dv) : null;
    }

    public function editable(): bool
    {
        return in_array($this->estado, [self::POR_REVISAR, self::ERROR], true);
    }
}
