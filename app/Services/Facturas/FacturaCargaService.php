<?php

namespace App\Services\Facturas;

use App\Jobs\Facturas\ProcesarFacturaCarga;
use App\Models\FacturaCarga;
use App\Models\FacturaCargaItem;
use App\Models\FacturaCargaLog;
use App\Models\FacturaItemAlias;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Ciclo de vida de una pre-carga: subir → en cola → transcribir → por revisar. */
class FacturaCargaService
{
    public function __construct(private TranscriptorService $ia)
    {
    }

    /**
     * Guarda el archivo, crea la pre-carga y la deja en cola.
     *
     * @param string      $contenido bytes del archivo
     * @return array{carga:FacturaCarga,duplicada:bool}
     */
    public function subir(string $contenido, string $nombreOriginal, int $userId, bool $encolar = true): array
    {
        $mime = ImagenService::mimeReal($contenido);
        if (!$mime) {
            throw new DomainException('Formato no soportado. Usa JPG, PNG, WEBP o PDF (las fotos HEIC del iPhone: ajusta la cámara a "Más compatible" o compártela como JPG).');
        }
        $max = (int) config('facturas.max_mb', 12) * 1024 * 1024;
        if (strlen($contenido) > $max) {
            throw new DomainException('El archivo supera ' . config('facturas.max_mb') . ' MB.');
        }

        $hash = hash('sha256', $contenido);
        $previa = FacturaCarga::where('archivo_hash', $hash)->whereNotIn('estado', [FacturaCarga::RECHAZADA, FacturaCarga::ERROR])->first();
        if ($previa) {
            return ['carga' => $previa, 'duplicada' => true];
        }

        $ext = match ($mime) {'application/pdf' => 'pdf', 'image/png' => 'png', 'image/webp' => 'webp', default => 'jpg'};
        $ruta = trim((string) config('facturas.carpeta', 'facturas'), '/') . '/' . date('Y/m') . '/' . $hash . '.' . $ext;
        Storage::disk(config('facturas.disco'))->put($ruta, $contenido);

        $carga = FacturaCarga::create([
            'user_id'        => $userId,
            'archivo_path'   => $ruta,
            'archivo_nombre' => mb_substr(basename($nombreOriginal) ?: ('factura.' . $ext), 0, 180),
            'archivo_mime'   => $mime,
            'archivo_bytes'  => strlen($contenido),
            'archivo_hash'   => $hash,
            'estado'         => FacturaCarga::EN_COLA,
        ]);
        $this->log($carga, 'subida', 'Archivo recibido (' . round(strlen($contenido) / 1024) . ' KB, ' . $mime . ').', 'info', [], $userId);

        if ($encolar) {
            $this->encolar($carga);
        }

        return ['carga' => $carga, 'duplicada' => false];
    }

    public function encolar(FacturaCarga $carga, ?int $userId = null): void
    {
        $carga->update(['estado' => FacturaCarga::EN_COLA, 'error_mensaje' => null, 'procesando_desde' => null]);
        $this->log($carga, 'en_cola', 'Enviada a la cola de transcripción.', 'info', [], $userId);
        ProcesarFacturaCarga::dispatch($carga->id);
    }

    /** Vuelve a intentar una carga con error o atascada. */
    public function reintentar(FacturaCarga $carga, int $userId): void
    {
        if (!in_array($carga->estado, [FacturaCarga::ERROR, FacturaCarga::PROCESANDO, FacturaCarga::EN_COLA, FacturaCarga::POR_REVISAR], true)) {
            throw new DomainException('Esta carga ya fue aprobada o rechazada.');
        }
        $carga->update(['intentos' => 0]);
        $this->log($carga, 'reintento', 'Reintento solicitado.', 'info', [], $userId);
        $this->encolar($carga, $userId);
    }

    /** Transcribe, valida y deja la carga lista para revisar. Lo llama el job. */
    public function procesar(FacturaCarga $carga): void
    {
        if (!in_array($carga->estado, [FacturaCarga::EN_COLA, FacturaCarga::PROCESANDO], true)) {
            return; // ya resuelta por otro intento
        }

        $carga->update(['estado' => FacturaCarga::PROCESANDO, 'procesando_desde' => now(), 'intentos' => $carga->intentos + 1, 'error_mensaje' => null]);
        $this->log($carga, 'procesando', 'Intento ' . $carga->intentos . ': enviando a la IA.', 'info', ['modelo' => config('facturas.modelo')]);

        $r = $this->ia->transcribir($carga);

        $n = Normalizador::normalizar($r['raw'], [
            'iva' => (float) config('facturas.iva', 0.19), 'tolerancia' => (int) config('facturas.tolerancia', 3), 'rut_empresa' => (string) config('facturas.rut_empresa'),
        ]);
        $e = $n['encabezado'];

        DB::transaction(function () use ($carga, $r, $n, $e) {
            $proveedorId = $e['proveedor_rut'] ? DB::table('proveedores')->where('rut', $e['proveedor_rut'])->value('id') : null;

            $carga->forceFill($e + [
                'proveedor_id'   => $proveedorId,
                'advertencias'   => $n['advertencias'],
                'respuesta_ia'   => $r['raw'],
                'modelo'         => $r['modelo'],
                'tokens_entrada' => $r['tokens_entrada'],
                'tokens_salida'  => $r['tokens_salida'],
                'duracion_ms'    => $r['duracion_ms'],
                'estado'         => FacturaCarga::POR_REVISAR,
                'procesada_at'   => now(),
                'procesando_desde' => null,
                'error_mensaje'  => null,
            ])->save();

            $carga->items()->delete();
            $candidatos = $this->candidatos();
            $alias = $e['proveedor_rut']
                ? FacturaItemAlias::where('proveedor_rut', $e['proveedor_rut'])->pluck('item_id', 'descripcion_norm')->all()
                : [];
            $aliasDestino = $e['proveedor_rut']
                ? FacturaItemAlias::where('proveedor_rut', $e['proveedor_rut'])->pluck('destino', 'descripcion_norm')->all()
                : [];

            foreach ($n['lineas'] as $l) {
                $sug = null;
                $norm = Coincidencias::normalizar($l['descripcion']);
                if (isset($alias[$norm])) {
                    $sug = ['tipo' => $aliasDestino[$norm], 'id' => (int) $alias[$norm], 'score' => 100];
                } else {
                    $sug = Coincidencias::sugerir($l['descripcion'], $l['codigo'], $candidatos, (float) config('facturas.similitud_minima', 0.55));
                }

                // Se preselecciona solo si hay buena certeza; si no, queda para que lo decida una persona
                $pre = $sug && $sug['score'] >= 75;
                FacturaCargaItem::create([
                    'carga_id' => $carga->id, 'linea' => $l['linea'], 'codigo' => $l['codigo'], 'descripcion' => $l['descripcion'],
                    'cantidad' => $l['cantidad'], 'unidad' => $l['unidad'], 'precio_unitario_neto' => $l['precio_unitario_neto'],
                    'descuento' => $l['descuento'], 'neto' => $l['neto'], 'iva' => $l['iva'], 'total' => $l['total'],
                    'destino' => $pre ? $sug['tipo'] : null, 'item_id' => $pre ? $sug['id'] : null,
                    'sugerido_tipo' => $sug['tipo'] ?? null, 'sugerido_id' => $sug['id'] ?? null, 'sugerido_score' => $sug['score'] ?? null,
                ]);
            }
        });

        $this->log($carga, 'transcrita', 'Transcripción lista: ' . count($n['lineas']) . ' líneas, ' . count($n['advertencias']) . ' advertencias.',
            $n['advertencias'] ? 'warning' : 'info',
            ['ms' => $r['duracion_ms'], 'tokens_entrada' => $r['tokens_entrada'], 'tokens_salida' => $r['tokens_salida'], 'advertencias' => $n['advertencias']]);
    }

    public function marcarError(FacturaCarga $carga, string $mensaje, bool $definitivo = true): void
    {
        $carga->update([
            'estado' => $definitivo ? FacturaCarga::ERROR : FacturaCarga::EN_COLA,
            'error_mensaje' => mb_substr($mensaje, 0, 1000), 'procesando_desde' => null,
        ]);
        $this->log($carga, $definitivo ? 'error' : 'reintento', $mensaje, $definitivo ? 'error' : 'warning');
    }

    public function log(FacturaCarga $carga, string $evento, ?string $mensaje = null, string $nivel = 'info', array $contexto = [], ?int $userId = null): void
    {
        try {
            FacturaCargaLog::create([
                'carga_id' => $carga->id, 'nivel' => $nivel, 'evento' => $evento,
                'mensaje' => $mensaje ? mb_substr($mensaje, 0, 500) : null, 'contexto' => $contexto ?: null, 'user_id' => $userId,
            ]);
        } catch (Throwable) {
            // la bitácora nunca debe romper el proceso
        }
    }

    /**
     * Cargas "procesando" desde hace más de X minutos: el worker murió o la IA no respondió.
     *
     * @return \Illuminate\Support\Collection<int,FacturaCarga>
     */
    public function atascadas()
    {
        return FacturaCarga::where('estado', FacturaCarga::PROCESANDO)
            ->where('procesando_desde', '<', now()->subMinutes((int) config('facturas.atascada_min', 10)))->get();
    }

    /** Subproductos y materias primas con las que se puede emparejar una línea. */
    public function candidatos(): array
    {
        $out = [];
        foreach (DB::table('materia_primas')->where('estado_id', 1)->get(['id', 'titulo']) as $m) {
            $out[] = ['tipo' => 'materia_prima', 'id' => (int) $m->id, 'nombre' => (string) $m->titulo, 'codigo' => null];
        }
        $subs = DB::table('subproductos as s')->join('productos as p', 'p.id', '=', 's.producto_id')
            ->get(['s.id', 's.subtitulo', 's.codigo_barra', 'p.titulo as producto']);
        foreach ($subs as $s) {
            $out[] = ['tipo' => 'subproducto', 'id' => (int) $s->id, 'nombre' => trim($s->producto . ' ' . $s->subtitulo), 'codigo' => $s->codigo_barra ? preg_replace('/\s+/', '', (string) $s->codigo_barra) : null];
        }

        return $out;
    }
}
