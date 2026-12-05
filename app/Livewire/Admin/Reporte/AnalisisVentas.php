<?php

namespace App\Livewire\Admin\Reporte;

use App\Jobs\Analisis\GenerarAnalisisVentas;
use App\Models\AnalisisVenta;
use App\Services\Analisis\VentasDatos;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;
use Livewire\Component;

/** Filtros de ventas a pedido: exporta a Excel/JSON y pide a Claude el análisis (días fuertes, producción y reposición). */
class AnalisisVentas extends Component
{
    public array $f = [];
    /** Selectores "agregar a la lista": productos / proveedores / materias */
    public array $agregar = ['productos' => '', 'proveedores' => '', 'materias' => ''];
    public ?int $verId = null;

    public function mount(): void
    {
        $this->f = VentasDatos::filtros([]);
        $this->f['notas'] = '';
        $this->verId = AnalisisVenta::query()->where('estado', 'listo')->latest('id')->value('id');
    }

    public function rango(string $r): void
    {
        [$d, $h] = match ($r) {
            '7'    => [now()->subDays(6), now()],
            '30'   => [now()->subDays(29), now()],
            '90'   => [now()->subDays(89), now()],
            '180'  => [now()->subDays(179), now()],
            'anio' => [now()->startOfYear(), now()],
            default => [now()->subDays(29), now()],
        };
        $this->f['desde'] = $d->toDateString();
        $this->f['hasta'] = $h->toDateString();
    }

    public function updatedAgregar($valor, $clave): void
    {
        $id = (int) $valor;
        if ($id && in_array($clave, ['productos', 'proveedores', 'materias'], true)) {
            $this->f[$clave] = array_values(array_unique(array_merge((array) ($this->f[$clave] ?? []), [$id])));
        }
        $this->agregar[$clave] = '';
    }

    public function quitar(string $lista, int $id): void
    {
        if (in_array($lista, ['categorias', 'productos', 'proveedores', 'materias'], true)) {
            $this->f[$lista] = array_values(array_diff((array) ($this->f[$lista] ?? []), [$id]));
        }
    }

    public function limpiar(): void
    {
        $notas = $this->f['notas'] ?? '';
        $this->f = VentasDatos::filtros([]);
        $this->f['notas'] = $notas;
    }

    #[Computed]
    public function filtros(): array
    {
        return VentasDatos::filtros($this->f);
    }

    #[Computed]
    public function previa(): array
    {
        return VentasDatos::vistaPrevia($this->filtros);
    }

    #[Computed]
    public function opciones(): array
    {
        return Cache::remember('analisis-ventas-opciones', 60, fn () => json_decode(json_encode(VentasDatos::opciones()), true));
    }

    #[Computed]
    public function historial()
    {
        return AnalisisVenta::query()->latest('id')->limit(15)->get(['id', 'titulo', 'estado', 'filtros', 'error', 'created_at', 'modelo']);
    }

    #[Computed]
    public function actual(): ?AnalisisVenta
    {
        return $this->verId ? AnalisisVenta::find($this->verId) : null;
    }

    public function analizar(): void
    {
        $f = $this->filtros;
        if ($this->previa['lineas'] === 0) {
            $this->dispatch('mensaje', texto: 'No hay ventas con estos filtros. Amplía el período o quita filtros.', icono: 'error');

            return;
        }

        $a = AnalisisVenta::create([
            'user_id' => Auth::id(),
            'titulo'  => 'Ventas ' . $f['desde'] . ' a ' . $f['hasta'],
            'estado'  => 'en_cola',
            'filtros' => $f,
        ]);
        GenerarAnalisisVentas::dispatch($a->id);
        $this->verId = $a->id;
        unset($this->historial, $this->actual);
        $this->dispatch('mensaje', texto: 'Análisis en proceso. Puede tardar un minuto.', icono: 'success');
    }

    public function ver(int $id): void
    {
        $this->verId = $id;
    }

    public function reintentar(int $id): void
    {
        $a = AnalisisVenta::find($id);
        if ($a && $a->estado === 'error') {
            $a->update(['estado' => 'en_cola', 'error' => null]);
            GenerarAnalisisVentas::dispatch($a->id);
            $this->verId = $a->id;
        }
    }

    public function eliminar(int $id): void
    {
        AnalisisVenta::whereKey($id)->delete();
        if ($this->verId === $id) {
            $this->verId = null;
        }
    }

    public function render()
    {
        return view('livewire.admin.reporte.analisis-ventas');
    }
}
