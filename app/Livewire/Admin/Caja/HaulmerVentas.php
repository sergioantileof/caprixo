<?php

namespace App\Livewire\Admin\Caja;

use App\Jobs\Haulmer\SincronizarHaulmerJob;
use App\Models\HaulmerAjuste;
use App\Models\HaulmerTransaccion;
use App\Services\Haulmer\HaulmerConciliador;
use App\Services\Haulmer\HaulmerReporte;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

/** Ventas de las máquinas POS Haulmer: indicadores, grilla y conciliación con la caja. */
class HaulmerVentas extends Component
{
    use WithPagination;

    public string $desde = '';
    public string $hasta = '';
    public string $serie = '';
    public string $medio = '';
    public string $conciliacion = '';
    public string $buscar = '';
    public string $vista = 'pos';          // pos | sin_pos

    public ?int $detalleId = null;         // transacción abierta en el panel de detalle
    public ?int $asociarId = null;         // transacción a la que se busca una venta de caja
    public string $docTipo = 'boleta';
    public string $docFolio = '';

    // Ajustes del proceso
    public bool $mostrarHistorico = false;
    public string $histDesde = '';
    public string $histHasta = '';
    public bool $mostrarAjustes = false;
    public bool $ajActivo = true;
    public string $ajInicio = '07:30';
    public string $ajFin = '21:30';
    public array $ajDias = [];

    public function mount(): void
    {
        $this->desde = $this->hasta = now()->toDateString();
        $this->histDesde = (string) config('haulmer.historico_desde', '2026-10-01');
        $this->histHasta = now()->toDateString();
        $this->cargarAjustes();
    }

    private function cargarAjustes(): void
    {
        $h = HaulmerAjuste::horario();
        $this->ajActivo = $h['activo'];
        $this->ajInicio = $h['inicio'];
        $this->ajFin = $h['fin'];
        $this->ajDias = array_map('strval', $h['dias']);
    }

    public function updated($campo): void
    {
        if (in_array($campo, ['desde', 'hasta', 'serie', 'medio', 'conciliacion', 'buscar'], true)) {
            $this->resetPage();
        }
    }

    public function rango(string $r): void
    {
        [$d, $h] = match ($r) {
            'ayer'   => [now()->subDay(), now()->subDay()],
            '7'      => [now()->subDays(6), now()],
            'semana' => [now()->startOfWeek(), now()],
            'mes'    => [now()->startOfMonth(), now()],
            default  => [now(), now()],
        };
        $this->desde = $d->toDateString();
        $this->hasta = $h->toDateString();
        $this->resetPage();
    }

    public function limpiar(): void
    {
        $this->reset('serie', 'medio', 'conciliacion', 'buscar');
        $this->resetPage();
    }

    #[Computed]
    public function filtros(): array
    {
        return HaulmerReporte::filtros(['desde' => $this->desde, 'hasta' => $this->hasta, 'serie' => $this->serie, 'medio' => $this->medio, 'conciliacion' => $this->conciliacion, 'buscar' => $this->buscar]);
    }

    #[Computed]
    public function indicadores(): array
    {
        return HaulmerReporte::indicadores($this->filtros);
    }

    #[Computed]
    public function cuadratura(): array
    {
        return HaulmerReporte::cuadratura($this->filtros);
    }

    #[Computed]
    public function detalle(): ?HaulmerTransaccion
    {
        return $this->detalleId ? HaulmerTransaccion::find($this->detalleId) : null;
    }

    #[Computed]
    public function candidatos()
    {
        $t = $this->asociarId ? HaulmerTransaccion::find($this->asociarId) : null;

        return $t ? HaulmerConciliador::candidatos($t) : collect();
    }

    // ---------------------------------------------------------------- acciones

    public function sincronizar(): void
    {
        HaulmerAjuste::guardar('sync_en_curso', 1);
        SincronizarHaulmerJob::dispatch($this->desde ?: null, $this->hasta ?: null);
        $this->dispatch('mensaje', texto: 'Sincronización en proceso…', icono: 'success');
    }

    /** Carga el historial entre dos fechas (no duplica lo que ya está guardado). */
    public function cargarHistorico(): void
    {
        $ok = fn ($f) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) && checkdate((int) substr($f, 5, 2), (int) substr($f, 8, 2), (int) substr($f, 0, 4));
        if (!$ok($this->histDesde) || !$ok($this->histHasta) || $this->histDesde > $this->histHasta) {
            $this->dispatch('mensaje', texto: 'Revisa las fechas del histórico.', icono: 'error');

            return;
        }
        HaulmerAjuste::guardar('sync_en_curso', 1);
        SincronizarHaulmerJob::dispatch($this->histDesde, $this->histHasta);
        $this->mostrarHistorico = false;
        $this->dispatch('mensaje', texto: 'Carga histórica en proceso. Puede tardar varios minutos.', icono: 'success');
    }

    public function conciliar(): void
    {
        $r = HaulmerConciliador::conciliar($this->filtros['desde'], $this->filtros['hasta']);
        $extra = $r['medios_corregidos'] ? " Se igualó el medio de pago de {$r['medios_corregidos']} venta(s) según el POS." : '';
        $this->dispatch('mensaje', texto: "{$r['conciliadas']} conciliadas, {$r['pendientes']} siguen pendientes.{$extra}", icono: ($r['conciliadas'] || $r['medios_corregidos']) ? 'success' : 'info');
        unset($this->indicadores);
    }

    public function ver(?int $id): void
    {
        $this->detalleId = $this->detalleId === $id ? null : $id;
        $this->asociarId = null;
        $t = $this->detalleId ? HaulmerTransaccion::find($this->detalleId) : null;
        $this->docTipo = $t?->documento_tipo ?: (string) config('haulmer.documento_tipo', 'boleta');
        $this->docFolio = (string) ($t?->documento_folio ?: ($t ? (HaulmerConciliador::folioDe($t) ?? '') : ''));
    }

    public function abrirAsociar(int $id): void
    {
        $this->asociarId = $id;
        $this->detalleId = $id;
        unset($this->candidatos);
    }

    public function asociar(int $txId, int $pedidoId, ?int $pagoId = null): void
    {
        $t = HaulmerTransaccion::find($txId);
        if (!$t || !DB::table('pedido_encabezados')->where('id', $pedidoId)->exists()) {
            return;
        }
        if ($this->docFolio !== '') {
            $t->documento_folio = mb_substr(trim($this->docFolio), 0, 30);
            $t->documento_tipo = in_array($this->docTipo, ['boleta', 'factura'], true) ? $this->docTipo : 'boleta';
            $t->save();
        }
        HaulmerConciliador::asociar($t, $pedidoId, $pagoId ?: null, 'manual', null, Auth::id());
        $this->asociarId = null;
        $this->dispatch('mensaje', texto: "Transacción asociada a la venta #{$pedidoId}.", icono: 'success');
    }

    public function desasociar(int $id): void
    {
        if ($t = HaulmerTransaccion::find($id)) {
            HaulmerConciliador::desasociar($t);
            $this->dispatch('mensaje', texto: 'Asociación eliminada.', icono: 'success');
        }
    }

    public function ignorar(int $id, bool $ignorar = true): void
    {
        if ($t = HaulmerTransaccion::find($id)) {
            if ($ignorar && $t->pedido_id) {
                HaulmerConciliador::desasociar($t);
            }
            $t->update(['conciliacion' => $ignorar ? 'ignorada' : 'pendiente']);
        }
    }

    /** Cambia el tipo (boleta / factura) y el folio del documento, también en la venta asociada. */
    public function guardarDocumento(int $id): void
    {
        $t = HaulmerTransaccion::find($id);
        if (!$t) {
            return;
        }
        $tipo = in_array($this->docTipo, ['boleta', 'factura'], true) ? $this->docTipo : 'boleta';
        $folio = mb_substr(trim($this->docFolio), 0, 30) ?: null;
        $t->update(['documento_tipo' => $tipo, 'documento_folio' => $folio]);
        if ($t->pedido_id) {
            DB::table('pedido_encabezados')->where('id', $t->pedido_id)->update([
                'documento_tipo' => $folio ? $tipo : null, 'documento_folio' => $folio, 'documento_origen' => $folio ? 'manual' : null, 'updated_at' => now(),
            ]);
        }
        $this->dispatch('mensaje', texto: 'Documento guardado.', icono: 'success');
    }

    public function guardarAjustes(): void
    {
        $ok = fn ($h) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h);
        if (!$ok($this->ajInicio) || !$ok($this->ajFin) || $this->ajInicio >= $this->ajFin) {
            $this->dispatch('mensaje', texto: 'Revisa las horas: formato HH:MM y la de inicio menor que la de término.', icono: 'error');

            return;
        }
        HaulmerAjuste::guardar('activo', $this->ajActivo ? 1 : 0);
        HaulmerAjuste::guardar('hora_inicio', $this->ajInicio);
        HaulmerAjuste::guardar('hora_fin', $this->ajFin);
        HaulmerAjuste::guardar('dias', implode(',', array_filter(array_map('intval', $this->ajDias))));
        $this->dispatch('mensaje', texto: 'Horario guardado.', icono: 'success');
    }

    public function render()
    {
        return view('livewire.admin.caja.haulmer-ventas', [
            'grilla'  => $this->vista === 'pos' ? HaulmerReporte::grilla($this->filtros, (int) config('haulmer.por_pagina', 25)) : null,
            'series'  => (array) config('haulmer.series', []),
            'sync'    => [
                'en_curso' => (bool) (int) HaulmerAjuste::leer('sync_en_curso', 0),
                'at'       => HaulmerAjuste::leer('ultima_sync_at'),
                'estado'   => HaulmerAjuste::leer('ultima_sync_estado'),
                'mensaje'  => HaulmerAjuste::leer('ultima_sync_mensaje'),
                'progreso' => HaulmerAjuste::leer('sync_progreso'),
            ],
            'horario' => HaulmerAjuste::horario(),
        ]);
    }
}
