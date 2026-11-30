<?php

namespace App\Livewire\Admin\Comunicacion;

use App\Services\Comunicaciones\ComunicacionService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class Panel extends Component
{
    #[Url(except: '')]
    public string $desde = '';
    #[Url(except: '')]
    public string $hasta = '';
    #[Url(except: '')]
    public string $canal = '';

    public function mount(): void
    {
        $this->desde = $this->desde ?: now()->startOfMonth()->toDateString();
        $this->hasta = $this->hasta ?: now()->toDateString();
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
    }

    #[Computed]
    public function metricas(): array
    {
        return app(ComunicacionService::class)->metricas($this->desde ?: null, $this->hasta ?: null, $this->canal ?: null);
    }

    /** Totales de ambos canales (o del filtrado). */
    #[Computed]
    public function totales(): array
    {
        $t = ['total' => 0, 'enviados' => 0, 'entregados' => 0, 'leidos' => 0, 'fallidos' => 0, 'cancelados' => 0, 'clics' => 0];
        foreach ($this->metricas['resumen'] as $r) {
            foreach ($t as $k => $_) {
                $t[$k] += (int) $r[$k];
            }
        }

        return $t;
    }

    /** Serie diaria para el gráfico. */
    #[Computed]
    public function grafico(): array
    {
        $dias = [];
        foreach ($this->metricas['diario'] as $r) {
            $d = $dias[$r['dia']] ??= ['enviados' => 0, 'entregados' => 0, 'leidos' => 0];
            $d['enviados'] += $r['enviados'];
            $d['entregados'] += $r['entregados'];
            $d['leidos'] += $r['leidos'];
            $dias[$r['dia']] = $d;
        }
        ksort($dias);

        return [
            'labels'     => array_map(fn ($d) => \Carbon\Carbon::parse($d)->format('d-m'), array_keys($dias)),
            'enviados'   => array_column($dias, 'enviados'),
            'entregados' => array_column($dias, 'entregados'),
            'leidos'     => array_column($dias, 'leidos'),
        ];
    }

    public function render()
    {
        return view('livewire.admin.comunicacion.panel');
    }
}
