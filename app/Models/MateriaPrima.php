<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'empresa', 'categoria', 'titulo', 'formato', 'cantidad',
    'precio', 'iva', 'neto', 'neto_unidad',
    'proveedor_id', 'user_id', 'estado_id',
])]
class MateriaPrima extends Model
{
    public const IVA = 0.19; // Chile

    public const EMPRESAS = [
        'amasandería'   => 'Amasandería',
        'centro market' => 'Centro Market',
    ];

    public const CATEGORIAS = [
        'materia prima' => 'Materia prima',
        'subproducto'   => 'Subproducto',
    ];

    public const FORMATOS = [
        'kilo'    => 'Kilo',
        'bolsa'   => 'Bolsa',
        'unidad'  => 'Unidad',
        'paquete' => 'Paquete',
        'botella' => 'Botella',
        'bidón' => 'Bidón',
        'corte' => 'Corte',
        'malla' => 'Malla',
        'caja' => 'Caja',
        'pote' => 'Pote',
        'galón' => 'Galón',
        'saco' => 'Saco',
        'pack' => 'Pack',
        'sobre' => 'Sobre',
        'tarro' => 'Tarro',
        'vacío' => 'Vacío',
        'rollo' => 'Rollo',
    ];

    public const ESTADOS = [
        1 => 'Activo',
        2 => 'Inactivo',
    ];

    /**
     * El precio se ingresa con IVA incluido.
     * neto = precio / 1.19 ; iva = precio - neto ; neto_unidad = neto / cantidad (2 decimales)
     */
    public static function calcular(int $precio, int $cantidad): array
    {
        $neto = (int) round($precio / (1 + self::IVA));
        $iva = $precio - $neto;
        // El neto por unidad conserva 2 decimales (columna decimal(12,2))
        $netoUnidad = $cantidad > 0 ? round($neto / $cantidad, 2) : 0.0;

        return ['iva' => $iva, 'neto' => $neto, 'neto_unidad' => $netoUnidad];
    }

    protected function casts(): array
    {
        return [
            'neto_unidad' => 'decimal:2',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class);
    }
}
