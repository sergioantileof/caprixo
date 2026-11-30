<?php

namespace App\Livewire\Admin\MateriaPrima;

use App\Livewire\Forms\MateriaPrimaForm;
use App\Models\MateriaPrima;
use App\Models\Proveedor;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ListMateriaPrima extends Component
{
    use WithPagination;

    public MateriaPrimaForm $form;

    #[Url(as: 'busqueda', except: '')]
    public string $busqueda = '';
    #[Url(except: '')]
    public string $empresa = '';
    #[Url(except: '')]
    public string $categoria = '';
    #[Url(except: '')]
    public string $estado = '';

    public string $ordenPor = 'titulo';
    public string $ordenDir = 'asc';

    public function updated($propiedad): void
    {
        if (in_array($propiedad, ['busqueda', 'empresa', 'categoria', 'estado'])) {
            $this->resetPage();
        }
    }

    public function limpiarFiltros(): void
    {
        $this->reset(['busqueda', 'empresa', 'categoria', 'estado']);
        $this->resetPage();
    }

    public function ordenar(string $columna): void
    {
        if (! in_array($columna, ['titulo', 'empresa', 'categoria', 'cantidad', 'precio', 'neto_unidad'])) {
            return;
        }

        $this->ordenDir = ($this->ordenPor === $columna && $this->ordenDir === 'asc') ? 'desc' : 'asc';
        $this->ordenPor = $columna;
    }

    public function editarMateriaPrima(int $materiaId)
    {
        $this->form->resetValidation();
        $this->form->setMateria(MateriaPrima::findOrFail($materiaId));

        $this->dispatch("modal", id:"modalEditar", estado:"show");
    }

    public function actualizarMateriaPrima()
    {
        $this->form->update();

        $this->form->reset();
        $this->dispatch("modal", id:"modalEditar", estado:"hide");
        $this->dispatch("mensaje", texto:"Materia prima actualizada exitosamente", icono:"success");
    }

    public function render()
    {
        // LOWER + LIKE: funciona igual en PostgreSQL y MySQL
        $termino = mb_strtolower(trim($this->busqueda));
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $termino) . '%';

        $materias = MateriaPrima::with(['proveedor:id,titulo'])
            ->when($termino !== '', function ($query) use ($like) {
                $query->where(function ($q) use ($like) {
                    $q->whereRaw('LOWER(titulo) LIKE ?', [$like])
                        ->orWhereHas('proveedor', fn ($p) => $p->whereRaw('LOWER(titulo) LIKE ?', [$like]));
                });
            })
            ->when($this->empresa !== '', fn ($q) => $q->where('empresa', $this->empresa))
            ->when($this->categoria !== '', fn ($q) => $q->where('categoria', $this->categoria))
            ->when($this->estado !== '', fn ($q) => $q->where('estado_id', $this->estado))
            ->orderBy($this->ordenPor, $this->ordenDir)
            ->paginate(15);

        $proveedores = Proveedor::orderBy('titulo')->get(['id', 'titulo', 'activo']);

        return view('livewire.admin.materia-prima.list-materia-prima', compact('materias', 'proveedores'));
    }
}
