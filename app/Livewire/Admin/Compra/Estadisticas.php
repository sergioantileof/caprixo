<?php

namespace App\Livewire\Admin\Compra;

use App\Services\EstadisticasCompras;
use App\Services\StockService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Panel de estadísticas de compras: gasto por período, ítems y proveedores más comprados, stock. */
class Estadisticas extends Component
{
    #[Url(as: 'desde', except: '')]
    public string $fechaDesde = '';
    #[Url(as: 'hasta', except: '')]
    public string $fechaHasta = '';

    public string $rangoActivo = 'mes';
    /** auto | dia | semana | mes */
    public string $agrupar = 'auto';
    /** todos | mp (materia prima) | sp (producto que se revende) | in (insumo) */
    public string $tipo = 'todos';
    /** monto | cantidad | veces */
    public string $orden = 'monto';

    public function mount(): void
    {
        if ($this->fechaDesde === '' || $this->fechaHasta === '') {
            $this->rango('mes');
        } else {
            $this->rangoActivo = '';
        }
    }

    public function rango(string $clave): void
    {
        if (!array_key_exists($clave, EstadisticasCompras::RANGOS)) {
            $clave = 'mes';
        }
        [$d, $h] = EstadisticasCompras::rango($clave);
        $this->rangoActivo = $clave;
        $this->fechaDesde = $d->format('Y-m-d');
        $this->fechaHasta = $h->format('Y-m-d');
        $this->refrescar();
    }

    public function updated($propiedad): void
    {
        if (in_array($propiedad, ['fechaDesde', 'fechaHasta'], true)) {
            $this->rangoActivo = '';
        }
        if (in_array($propiedad, ['fechaDesde', 'fechaHasta', 'agrupar', 'tipo', 'orden'], true)) {
            $this->refrescar();
        }
    }

    private function refrescar(): void
    {
        unset($this->panel);
        $this->dispatch('compras-graficos', datos: $this->graficos());
    }

    #[Computed]
    public function fechas(): array
    {
        return StockService::fechas($this->fechaDesde, $this->fechaHasta);
    }

    #[Computed]
    public function panel(): array
    {
        [$d, $h] = $this->fechas;

        return EstadisticasCompras::panel($d, $h, $this->tipo, $this->orden, $this->agrupar);
    }

    #[Computed]
    public function temporalidades(): array
    {
        return EstadisticasCompras::porTemporalidad();
    }

    #[Computed]
    public function stock(): array
    {
        return EstadisticasCompras::stock();
    }

    /** Datos para Chart.js. */
    public function graficos(): array
    {
        $p = $this->panel;
        $items = array_slice($p['items'], 0, 10);

        return [
            'evolucion'   => $p['evolucion'],
            'items'       => ['labels' => array_column($items, 'nombre'), 'valor' => array_column($items, 'neto')],
            'proveedores' => ['labels' => array_column($p['proveedores'], 'proveedor'), 'valor' => array_column($p['proveedores'], 'neto')],
            'tipos'       => $p['tipos'],
        ];
    }

    public function render()
    {
        return view('livewire.admin.compra.estadisticas');
    }
}
