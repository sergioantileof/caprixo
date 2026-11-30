<?php

namespace App\Livewire\Admin\Receta;

use App\Models\Receta;
use App\Services\RecetaCostoService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ListReceta extends Component
{
    use WithPagination;

    #[Url(as: 'busqueda', except: '')]
    public string $busqueda = '';
    #[Url(except: '')]
    public string $categoria = '';
    #[Url(except: '')]
    public string $estado = '';

    public ?int $recetaVistaId = null;

    public function updated($propiedad): void
    {
        if (in_array($propiedad, ['busqueda', 'categoria', 'estado'])) {
            $this->resetPage();
        }
    }

    public function limpiarFiltros(): void
    {
        $this->reset(['busqueda', 'categoria', 'estado']);
        $this->resetPage();
    }

    public function verReceta(int $recetaId)
    {
        $this->recetaVistaId = $recetaId;

        $this->dispatch("modal", id:"modalReceta", estado:"show");
    }

    public function recalcularCostos(int $recetaId)
    {
        RecetaCostoService::recalcular(Receta::findOrFail($recetaId));

        $this->dispatch("mensaje", texto:"Costos recalculados con los precios actuales", icono:"success");
    }

    #[Computed]
    public function recetaVista(): ?Receta
    {
        return $this->recetaVistaId
            ? Receta::with(['ingredientes.materiaPrima:id,titulo,formato', 'pasos'])->find($this->recetaVistaId)
            : null;
    }

    public function render()
    {
        $termino = mb_strtolower(trim($this->busqueda));
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $termino) . '%';

        $recetas = Receta::query()
            ->when($termino !== '', fn ($q) => $q->whereRaw('LOWER(titulo) LIKE ?', [$like]))
            ->when($this->categoria !== '', fn ($q) => $q->where('categoria', $this->categoria))
            ->when($this->estado !== '', fn ($q) => $q->where('estado_id', $this->estado))
            ->orderBy('titulo')
            ->paginate(8);

        return view('livewire.admin.receta.list-receta', compact('recetas'));
    }
}
