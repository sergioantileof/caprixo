<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'usuario_abierta', 'estado', 'abierta_at', 'cerrada_at', 'monto_inicial', 'nota_apertura', 'cerrada_por',
    'n_ventas', 'total_ventas', 'total_descuentos', 'total_ingresos', 'total_retiros', 'total_gastos',
    'total_esperado', 'total_declarado', 'total_faltante', 'total_sobrante', 'cierre', 'nota_cierre',
    'aprobada_por', 'aprobada_at', 'nota_aprobacion',
])]
class Caja extends Model
{
    protected $table = 'cajas';

    protected function casts(): array
    {
        return [
            'abierta_at'  => 'datetime',
            'cerrada_at'  => 'datetime',
            'aprobada_at' => 'datetime',
            'cierre'      => 'array',
        ];
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cerradaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrada_por');
    }

    public function aprobadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aprobada_por');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(CajaMovimiento::class, 'caja_id');
    }

    public function estaAbierta(): bool
    {
        return $this->estado === 'abierta';
    }

    /** Diferencia neta del cierre: positivo = sobrante, negativo = faltante. */
    public function diferencia(): int
    {
        return (int) $this->total_sobrante - (int) $this->total_faltante;
    }
}
