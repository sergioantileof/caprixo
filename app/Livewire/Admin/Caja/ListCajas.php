<?php

namespace App\Livewire\Admin\Caja;

use App\Models\Caja;
use App\Models\User;
use App\Services\CajaService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Grilla con todas las cajas, filtros, detalle de cuadratura, aprobación y exportación a PDF / Excel. */
class ListCajas extends Component
{
    use WithPagination;

    #[Url(except: '')] public string $desde = '';
    #[Url(except: '')] public string $hasta = '';
    #[Url(as: 'usuario', except: '')] public string $userId = '';
    #[Url(except: '')] public string $estado = '';

    public ?int $detalleId = null;
    public string $notaAprobacion = '';

    public function mount(): void
    {
        $this->desde = $this->desde ?: now()->startOfMonth()->toDateString();
        $this->hasta = $this->hasta ?: now()->toDateString();
    }

    public function updated($propiedad): void
    {
        if (in_array($propiedad, ['desde', 'hasta', 'userId', 'estado'], true)) {
            $this->resetPage();
        }
    }

    public function periodo(string $tipo): void
    {
        [$this->desde, $this->hasta] = match ($tipo) {
            'hoy'  => [now()->toDateString(), now()->toDateString()],
            '7'    => [now()->subDays(6)->toDateString(), now()->toDateString()],
            'mes'  => [now()->startOfMonth()->toDateString(), now()->toDateString()],
            'anio' => [now()->startOfYear()->toDateString(), now()->toDateString()],
            default => [$this->desde, $this->hasta],
        };
        $this->resetPage();
    }

    public function limpiar(): void
    {
        $this->reset(['userId', 'estado']);
        $this->periodo('mes');
    }

    private function esAdmin(): bool
    {
        return (bool) Auth::user()?->admin;
    }

    /** Un usuario normal solo ve sus propias cajas; un administrador ve todas. */
    private function soloUsuario(): ?int
    {
        return $this->esAdmin() ? null : (int) Auth::id();
    }

    private function filtros(): array
    {
        return ['desde' => $this->desde, 'hasta' => $this->hasta, 'user_id' => $this->userId, 'estado' => $this->estado];
    }

    /** Parámetros que se pasan a los enlaces de exportación. */
    #[Computed]
    public function filtrosUrl(): array
    {
        return array_filter($this->filtros(), fn ($v) => $v !== '' && $v !== null);
    }

    #[Computed]
    public function totales(): array
    {
        $svc = app(CajaService::class);
        $todas = $svc->filas($svc->consulta($this->filtros(), $this->soloUsuario())->get());

        return $svc->totalesFilas($todas) + ['cajas' => count($todas)];
    }

    #[Computed]
    public function usuarios()
    {
        if (!$this->esAdmin()) {
            return collect();
        }

        return User::whereIn('id', Caja::select('user_id')->distinct())->orderBy('name')->get(['id', 'name', 'lastname']);
    }

    #[Computed]
    public function detalle(): ?array
    {
        if (!$this->detalleId) {
            return null;
        }
        $svc = app(CajaService::class);
        $caja = $svc->consulta([], $this->soloUsuario())->with(['cerradaPor', 'aprobadaPor', 'movimientos.usuario'])->find($this->detalleId);
        if (!$caja) {
            return null;
        }

        return ['caja' => $caja, 'resumen' => $svc->resumen($caja), 'ventas' => $svc->ventasDelTurno($caja->id, 200)];
    }

    public function ver(int $id): void
    {
        $this->detalleId = $id;
        $this->notaAprobacion = '';
        unset($this->detalle);
        if (!$this->detalle) {
            $this->detalleId = null;

            return;
        }
        $this->dispatch('modal', id: 'modalCajaListadoDetalle', estado: 'show');
    }

    public function aprobar(CajaService $svc): void
    {
        if (!$this->esAdmin()) {
            $this->dispatch('mensaje', texto: 'Solo un administrador puede aprobar cuadraturas.', icono: 'error');

            return;
        }

        try {
            $svc->aprobar((int) $this->detalleId, (int) Auth::id(), $this->notaAprobacion);
        } catch (DomainException $e) {
            $this->dispatch('mensaje', texto: $e->getMessage(), icono: 'error');

            return;
        }

        $this->notaAprobacion = '';
        unset($this->detalle);
        $this->dispatch('alerta', titulo: 'Cuadratura aprobada', icono: 'success');
    }

    public string $motivoReapertura = '';

    public function reabrir(CajaService $svc): void
    {
        if (!$this->esAdmin()) {
            $this->dispatch('mensaje', texto: 'Solo un administrador puede reabrir una caja.', icono: 'error');

            return;
        }

        try {
            $caja = $svc->reabrir((int) $this->detalleId, (int) Auth::id(), $this->motivoReapertura);
        } catch (DomainException $e) {
            $this->dispatch('mensaje', texto: $e->getMessage(), icono: 'error');

            return;
        }

        $this->motivoReapertura = '';
        unset($this->detalle);
        $this->dispatch('modal', id: 'modalCajaListadoDetalle', estado: 'hide');
        $this->dispatch('alerta', titulo: "Caja N° {$caja->id} reabierta", icono: 'success');
    }

    public function render()
    {
        $svc = app(CajaService::class);
        $pagina = $svc->consulta($this->filtros(), $this->soloUsuario())->paginate((int) config('caja.por_pagina', 15));

        return view('livewire.admin.caja.list-cajas', [
            'pagina' => $pagina,
            'filas'  => $svc->filas($pagina->getCollection()),
            'admin'  => $this->esAdmin(),
        ]);
    }
}
