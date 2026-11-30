<?php

namespace App\Livewire\Admin\Reporte;

use App\Services\ReporteVentasService;
use Carbon\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class ReporteVentas extends Component
{
    #[Url(as: 'desde', except: '')]
    public string $fechaDesde = '';
    #[Url(as: 'hasta', except: '')]
    public string $fechaHasta = '';
    #[Url(except: 'confirmadas')]
    public string $estado = 'confirmadas';
    #[Url(except: '')]
    public string $medioPago = '';
    #[Url(except: '')]
    public string $tipoEntrega = '';

    // Filtros de la tabla de productos (no afectan los gráficos)
    public string $categoria = '';
    public string $busqueda = '';
    public string $orden = 'unidades';
    public bool $verTodos = false;

    public string $rangoActivo = 'mes';

    public function mount()
    {
        if ($this->fechaDesde === '' || $this->fechaHasta === '') {
            $this->rango('mes');
        } else {
            $this->rangoActivo = '';
        }
    }

    /** Rangos rápidos de fecha. */
    public function rango(string $clave)
    {
        $hoy = Carbon::now();

        [$desde, $hasta] = match ($clave) {
            'hoy'          => [$hoy->copy(), $hoy->copy()],
            'semana'       => [$hoy->copy()->subDays(6), $hoy->copy()],
            'treinta'      => [$hoy->copy()->subDays(29), $hoy->copy()],
            'mesAnterior'  => [$hoy->copy()->subMonthNoOverflow()->startOfMonth(), $hoy->copy()->subMonthNoOverflow()->endOfMonth()],
            'anio'         => [$hoy->copy()->startOfYear(), $hoy->copy()],
            default        => [$hoy->copy()->startOfMonth(), $hoy->copy()],
        };

        $this->rangoActivo = $clave;
        $this->fechaDesde = $desde->format('Y-m-d');
        $this->fechaHasta = $hasta->format('Y-m-d');

        $this->actualizarGraficos();
    }

    public function updated($propiedad)
    {
        if (in_array($propiedad, ['fechaDesde', 'fechaHasta'])) {
            $this->rangoActivo = '';
        }

        if (in_array($propiedad, ['fechaDesde', 'fechaHasta', 'estado', 'medioPago', 'tipoEntrega'])) {
            $this->actualizarGraficos();
        }
    }

    public function limpiarFiltrosProductos()
    {
        $this->reset(['categoria', 'busqueda']);
        $this->orden = 'unidades';
    }

    private function actualizarGraficos(): void
    {
        $this->dispatch('reporte-graficos', datos: $this->graficos);
    }

    /** Fechas válidas: si vienen mal o invertidas se corrigen. */
    #[Computed]
    public function fechas(): array
    {
        try {
            $desde = Carbon::parse($this->fechaDesde)->startOfDay();
            $hasta = Carbon::parse($this->fechaHasta)->endOfDay();
        } catch (\Throwable $e) {
            $desde = Carbon::now()->startOfMonth();
            $hasta = Carbon::now()->endOfDay();
        }

        return $desde->gt($hasta) ? [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()] : [$desde, $hasta];
    }

    #[Computed]
    public function reporte(): array
    {
        [$desde, $hasta] = $this->fechas;

        return ReporteVentasService::generar($desde, $hasta, $this->estado, $this->medioPago, $this->tipoEntrega);
    }

    /** Productos filtrados y ordenados para la tabla. */
    #[Computed]
    public function productosFiltrados()
    {
        $orden = $this->orden === 'total' ? 'total' : 'unidades';
        $termino = mb_strtolower(trim($this->busqueda));

        return $this->reporte['productos']
            ->when($this->categoria !== '', fn ($c) => $c->where('categoria_id', (int) $this->categoria))
            ->when($termino !== '', fn ($c) => $c->filter(fn ($p) => str_contains(mb_strtolower($p['nombre']), $termino)))
            ->sortByDesc($orden)
            ->values();
    }

    #[Computed]
    public function topPorCategoria(): array
    {
        return ReporteVentasService::topPorCategoria($this->reporte['productos'], $this->reporte['categorias'], $this->orden);
    }

    /** Datos que consumen los gráficos Chart.js. */
    #[Computed]
    public function graficos(): array
    {
        $r = $this->reporte;

        return [
            'dias' => [
                'labels' => array_column($r['por_dia'], 'etiqueta'),
                'total'  => array_column($r['por_dia'], 'total'),
            ],
            'meses' => [
                'labels' => array_column($r['por_mes'], 'etiqueta'),
                'total'  => array_column($r['por_mes'], 'total'),
            ],
            'medios' => [
                'labels' => array_column($r['por_medio_pago'], 'etiqueta'),
                'total'  => array_column($r['por_medio_pago'], 'total'),
            ],
            'categorias' => [
                'labels' => $r['categorias']->pluck('nombre')->all(),
                'total'  => $r['categorias']->pluck('total')->all(),
            ],
        ];
    }

    public function render()
    {
        return view('livewire.admin.reporte.reporte-ventas', [
            'mediosPago'    => collect(ReporteVentasService::opciones('medio_pago'))
                ->merge(array_keys(ReporteVentasService::MEDIOS_PAGO))->unique()->values(),
            'tiposEntrega'  => collect(ReporteVentasService::opciones('tipo_entrega'))
                ->merge(array_keys(ReporteVentasService::TIPOS_ENTREGA))->unique()->values(),
        ]);
    }
}
