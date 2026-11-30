<?php

namespace App\Livewire\Admin\Reporte;

use App\Exports\SubproductosProveedorExport;
use App\Models\Proveedor;
use App\Services\ReporteSubproductosService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class SubproductosProveedor extends Component
{
    #[Url(as: 'desde', except: '')]
    public string $fechaDesde = '';
    #[Url(as: 'hasta', except: '')]
    public string $fechaHasta = '';
    /** '' = todos | 'sin' = sin proveedor | id */
    #[Url(as: 'proveedor', except: '')]
    public string $proveedor = '';
    #[Url(except: 'confirmadas')]
    public string $estado = 'confirmadas';
    #[Url(as: 'q', except: '')]
    public string $busqueda = '';
    #[Url(except: 'monto')]
    public string $orden = 'monto';
    #[Url(as: 'sinventas', except: true)]
    public bool $sinVentas = true;

    public string $rangoActivo = 'mes';

    public function mount()
    {
        if ($this->fechaDesde === '' || $this->fechaHasta === '') {
            $this->rango('mes');
        } else {
            $this->rangoActivo = '';
        }
    }

    public function rango(string $clave)
    {
        [$desde, $hasta] = ReporteSubproductosService::rango($clave);

        $this->rangoActivo = $clave;
        $this->fechaDesde = $desde->format('Y-m-d');
        $this->fechaHasta = $hasta->format('Y-m-d');
    }

    public function updated($propiedad)
    {
        if (in_array($propiedad, ['fechaDesde', 'fechaHasta'])) {
            $this->rangoActivo = '';
        }
    }

    public function limpiar()
    {
        $this->reset(['proveedor', 'busqueda', 'orden', 'sinVentas', 'estado']);
        $this->rango('mes');
    }

    #[Computed]
    public function fechas(): array
    {
        return ReporteSubproductosService::fechas($this->fechaDesde, $this->fechaHasta);
    }

    #[Computed]
    public function reporte(): array
    {
        [$desde, $hasta] = $this->fechas;

        return ReporteSubproductosService::generar(
            $desde, $hasta, $this->proveedor, $this->estado, $this->busqueda, $this->orden, $this->sinVentas
        );
    }

    /** Descarga el Excel con exactamente los filtros que se ven en pantalla. */
    public function exportarExcel()
    {
        [$desde, $hasta] = $this->fechas;

        return Excel::download(
            new SubproductosProveedorExport($desde, $hasta, $this->proveedor, $this->estado, $this->busqueda, $this->orden, $this->sinVentas),
            'Subproductos_Proveedor_' . date('Ymd-His') . '.xlsx'
        );
    }

    public function render()
    {
        return view('livewire.admin.reporte.subproductos-proveedor', [
            'proveedores' => Proveedor::orderBy('titulo', 'asc')->get(),
        ]);
    }
}
