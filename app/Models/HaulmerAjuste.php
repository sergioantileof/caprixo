<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** Ajustes del proceso Haulmer guardados en la base de datos (horario, última sincronización…). */
class HaulmerAjuste extends Model
{
    protected $table = 'haulmer_ajustes';
    protected $primaryKey = 'clave';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];

    public static function leer(string $clave, mixed $defecto = null): mixed
    {
        if (!Schema::hasTable('haulmer_ajustes')) {
            return $defecto;
        }
        $v = static::query()->whereKey($clave)->value('valor');

        return $v === null ? $defecto : $v;
    }

    public static function guardar(string $clave, mixed $valor): void
    {
        static::query()->updateOrInsert(['clave' => $clave], ['valor' => is_scalar($valor) || $valor === null ? $valor : json_encode($valor), 'updated_at' => now(), 'created_at' => now()]);
    }

    /** Horario efectivo del proceso: lo guardado en pantalla o, si no hay, el valor inicial de config/haulmer.php. */
    public static function horario(): array
    {
        $c = config('haulmer.horario');

        return [
            'activo' => (bool) (int) static::leer('activo', (int) $c['activo']),
            'inicio' => (string) static::leer('hora_inicio', $c['inicio']),
            'fin'    => (string) static::leer('hora_fin', $c['fin']),
            'dias'   => array_values(array_filter(array_map('intval', explode(',', (string) static::leer('dias', implode(',', $c['dias'])))))),
        ];
    }
}
