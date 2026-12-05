<?php

namespace App\Livewire\Admin\Stock;

use App\Exports\StockExport;
use App\Livewire\Forms\StockMovimientoForm;
use App\Models\Proveedor;
use App\Services\StockCalculator;
use App\Services\StockService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class Inventario extends Component
{
    #[Url(as: 'q', except: '')]
    public string $busqueda = '';
    #[Url(except: '')]
    public string $tipo = '';
    #[Url(except: '')]
    public string $estado = '';

    public StockMovimientoForm $form;

    /** Ítem cuyo kardex se está viendo. */
    public string $kardexClave = '';

    #[Computed]
    public function todos(): array
    {
        return StockService::resumen();
    }

    #[Computed]
    public function filas(): Collection
    {
        $q = mb_strtolower(trim($this->busqueda));

        return collect($this->todos)
            ->when($this->tipo !== '', fn ($c) => $c->where('categoria', $this->tipo))
            ->when($this->estado !== '', fn ($c) => $c->where('estado', $this->estado))
            ->when($q !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower($r['nombre'] . ' ' . $r['detalle']), $q)))
            ->values();
    }

    #[Computed]
    public function kardex(): ?array
    {
        if ($this->kardexClave === '') {
            return null;
        }
        $k = StockCalculator::kardex(StockService::datos(), $this->kardexClave);
        if ($k) {
            $k['kardex'] = array_slice(array_reverse($k['kardex']), 0, 200); // más reciente primero
        }

        return $k;
    }

    public function verKardex(string $clave): void
    {
        $this->kardexClave = $clave;
        $this->dispatch('modal', id: 'modalKardex', estado: 'show');
    }

    public function nuevoMovimiento(string $clave, string $tipo): void
    {
        $item = $this->todos[$clave] ?? null;
        if (!$item) {
            return;
        }
        $this->form->preparar($clave, $tipo, $item['tipo']);
        $this->dispatch('modal', id: 'modalMovimiento', estado: 'show');
    }

    public function updatedFormTipo(): void
    {
        $item = $this->todos[$this->form->clave] ?? null;
        $this->form->motivo = match ($this->form->tipo) {
            'entrada' => ($item['tipo'] ?? 'insumo') === 'insumo' ? 'compra' : 'produccion',
            'salida'  => 'uso',
            default   => '',
        };
    }

    public function guardarMovimiento(): void
    {
        try {
            $mensaje = $this->form->guardar();
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->dispatch('mensaje', texto: 'Se produjo un error: ' . $e->getMessage(), icono: 'error');

            return;
        }

        StockService::olvidar();
        unset($this->todos, $this->filas, $this->kardex);
        $this->form->reset();
        $this->dispatch('modal', id: 'modalMovimiento', estado: 'hide');
        $this->dispatch('mensaje', texto: $mensaje, icono: 'success');
    }

    public function exportar()
    {
        [$desde, $hasta] = StockService::fechas(now()->startOfMonth()->toDateString(), now()->toDateString());

        return Excel::download(new StockExport($desde, $hasta), 'Stock_' . date('Ymd-His') . '.xlsx');
    }

    public function render()
    {
        return view('livewire.admin.stock.inventario', [
            'proveedores' => Proveedor::orderBy('titulo')->get(['id', 'titulo']),
            'motivos'     => StockMovimientoForm::MOTIVOS,
        ]);
    }
}
