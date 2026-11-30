<?php

namespace App\Livewire\Admin\Stock;

use App\Exports\StockExport;
use App\Services\StockCalculator;
use App\Services\StockService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class Movimientos extends Component
{
    #[Url(as: 'desde', except: '')]
    public string $fechaDesde = '';
    #[Url(as: 'hasta', except: '')]
    public string $fechaHasta = '';
    #[Url(except: '')]
    public string $tipo = '';
    #[Url(except: '')]
    public string $origen = '';
    #[Url(as: 'q', except: '')]
    public string $busqueda = '';

    public string $rangoActivo = 'mes';
    public int $limite = 50;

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
        $this->limite = 50;
    }

    public function updated($propiedad): void
    {
        if (in_array($propiedad, ['fechaDesde', 'fechaHasta'])) {
            $this->rangoActivo = '';
        }
        if ($propiedad !== 'limite') {
            $this->limite = 50;
        }
    }

    public function masFilas(): void
    {
        $this->limite += 50;
    }

    #[Computed]
    public function fechas(): array
    {
        return StockService::fechas($this->fechaDesde, $this->fechaHasta);
    }

    #[Computed]
    public function movimientos(): array
    {
        [$d, $h] = $this->fechas;

        return StockCalculator::movimientos(
            StockService::datos(), $d->toDateTimeString(), $h->toDateTimeString(),
            $this->tipo ?: null, $this->origen ?: null, $this->busqueda ?: null
        );
    }

    public function exportar()
    {
        [$d, $h] = $this->fechas;

        return Excel::download(new StockExport($d, $h, $this->tipo ?: null, $this->origen ?: null, $this->busqueda ?: null), 'Stock_Movimientos_' . date('Ymd-His') . '.xlsx');
    }

    public function render()
    {
        return view('livewire.admin.stock.movimientos');
    }
}
