<?php

namespace App\Livewire\Admin\Stock;

use App\Exports\StockExport;
use App\Services\StockCalculator;
use App\Services\StockService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class Panel extends Component
{
    #[Url(as: 'desde', except: '')]
    public string $fechaDesde = '';
    #[Url(as: 'hasta', except: '')]
    public string $fechaHasta = '';

    public string $rangoActivo = 'mes';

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
        [$d, $h] = StockService::rango($clave);
        $this->rangoActivo = $clave;
        $this->fechaDesde = $d->format('Y-m-d');
        $this->fechaHasta = $h->format('Y-m-d');
        $this->actualizarGraficos();
    }

    public function updated($propiedad): void
    {
        if (in_array($propiedad, ['fechaDesde', 'fechaHasta'])) {
            $this->rangoActivo = '';
            $this->actualizarGraficos();
        }
    }

    private function actualizarGraficos(): void
    {
        unset($this->panel);
        $this->dispatch('stock-graficos', datos: $this->graficos());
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

        return StockCalculator::panel(StockService::datos(), $d->toDateTimeString(), $h->toDateTimeString());
    }

    /** Datos que consumen los gráficos Chart.js. */
    public function graficos(): array
    {
        $p = $this->panel;

        return [
            'dia'      => $p['por_dia'],
            'mes'      => $p['por_mes'],
            'tipo'     => $p['por_tipo'],
            'stock'    => ['labels' => array_column($p['top_stock'], 'nombre'), 'valor' => array_column($p['top_stock'], 'valor')],
            'consumo'  => ['labels' => array_column($p['top_consumo'], 'nombre'), 'valor' => array_column($p['top_consumo'], 'valor')],
        ];
    }

    public function exportar()
    {
        [$d, $h] = $this->fechas;

        return Excel::download(new StockExport($d, $h), 'Stock_Panel_' . date('Ymd-His') . '.xlsx');
    }

    public function render()
    {
        return view('livewire.admin.stock.panel');
    }
}
