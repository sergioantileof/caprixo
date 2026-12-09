<?php

namespace App\Livewire\Admin\Caja;

use App\Services\Haulmer\HaulmerAbonos as Abonos;
use Livewire\Attributes\Computed;
use Livewire\Component;

/** Dashboard de abonos de Haulmer: ventas, comisiones y total depositado por fecha de abono, con el detalle de cada depósito. */
class HaulmerAbonos extends Component
{
    public string $desde = '';
    public string $hasta = '';
    public string $serie = '';
    public string $medio = '';
    public ?string $fechaSel = null;

    public function mount(): void
    {
        $f = Abonos::filtros([]);
        $this->desde = $f['desde'];
        $this->hasta = $f['hasta'];
    }

    public function filtros(): array
    {
        return ['desde' => $this->desde, 'hasta' => $this->hasta, 'serie' => $this->serie, 'medio' => $this->medio];
    }

    #[Computed]
    public function cuotas()
    {
        return Abonos::cuotas($this->filtros());
    }

    #[Computed]
    public function resumen(): array
    {
        return Abonos::resumen($this->cuotas);
    }

    #[Computed]
    public function detalle()
    {
        return $this->fechaSel ? $this->cuotas->where('fecha_abono', $this->fechaSel)->values() : collect();
    }

    public function ver(string $fecha): void
    {
        $this->fechaSel = $this->fechaSel === $fecha ? null : $fecha;
    }

    public function rango(string $r): void
    {
        $hoy = now();
        [$this->desde, $this->hasta] = match ($r) {
            'semana' => [$hoy->copy()->startOfWeek()->toDateString(), $hoy->copy()->endOfWeek()->toDateString()],
            'mes' => [$hoy->copy()->startOfMonth()->toDateString(), $hoy->copy()->addDays(7)->toDateString()],
            'mes_ant' => [$hoy->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $hoy->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            default => [$hoy->toDateString(), $hoy->copy()->addDays(14)->toDateString()],
        };
        $this->fechaSel = null;
    }

    public function updated($prop): void
    {
        if (in_array($prop, ['desde', 'hasta', 'serie', 'medio'], true)) {
            $this->fechaSel = null;
        }
    }

    public function render()
    {
        return view('livewire.admin.caja.haulmer-abonos', ['series' => (array) config('haulmer.series', []), 'sinFecha' => Abonos::sinFechaAbono()]);
    }
}
