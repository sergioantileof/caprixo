<?php

namespace App\Livewire\Admin\Proveedor;

use App\Livewire\Forms\ProveedorForm;
use App\Models\Proveedor;
use App\Services\RutService;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ListProveedor extends Component
{
    use WithPagination;

    public ProveedorForm $form;

    #[Url(as: 'busqueda', except: '')]
    public string $busqueda = '';
    #[Url(except: '')]
    public string $estado = '';

    public function updated($propiedad): void
    {
        if (in_array($propiedad, ['busqueda', 'estado'])) {
            $this->resetPage();
        }
    }

    public function limpiarFiltros(): void
    {
        $this->reset(['busqueda', 'estado']);
        $this->resetPage();
    }

    public function nuevoProveedor()
    {
        $this->form->reset();
        $this->form->resetValidation();

        $this->dispatch("modal", id:"modalProveedor", estado:"show");
    }

    public function editarProveedor(int $proveedorId)
    {
        $this->form->resetValidation();
        $this->form->setProveedor(Proveedor::findOrFail($proveedorId));

        $this->dispatch("modal", id:"modalProveedor", estado:"show");
    }

    public function crearProveedor()
    {
        $this->form->store();

        $this->form->reset();
        $this->dispatch("modal", id:"modalProveedor", estado:"hide");
        $this->dispatch("mensaje", texto:"Proveedor creado exitosamente", icono:"success");
    }

    public function actualizarProveedor()
    {
        $this->form->update();

        $this->form->reset();
        $this->dispatch("modal", id:"modalProveedor", estado:"hide");
        $this->dispatch("mensaje", texto:"Proveedor actualizado exitosamente", icono:"success");
    }

    public function cambiarEstado(int $proveedorId)
    {
        $proveedor = Proveedor::findOrFail($proveedorId);
        $proveedor->update(['activo' => ! $proveedor->activo]);

        $this->dispatch("mensaje", texto:"Proveedor " . ($proveedor->activo ? "activado" : "desactivado"), icono:"success");
    }

    public function render()
    {
        $termino = mb_strtolower(trim($this->busqueda));
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $termino) . '%';
        $partesRut = $termino !== '' ? RutService::separar($termino) : null;
        $soloDigitos = $termino !== '' && ctype_digit($termino) && strlen($termino) <= 8;

        $proveedores = Proveedor::query()
            ->when($termino !== '', function ($query) use ($like, $partesRut, $soloDigitos, $termino) {
                $query->where(function ($q) use ($like, $partesRut, $soloDigitos, $termino) {
                    // LOWER + LIKE: funciona igual en PostgreSQL y MySQL
                    $q->whereRaw('LOWER(titulo) LIKE ?', [$like]);

                    if ($soloDigitos) {
                        $q->orWhere('rut', (int) $termino);
                    } elseif ($partesRut && preg_match('/[-.]/', $termino)) {
                        $q->orWhere('rut', $partesRut['rut']);
                    }
                });
            })
            ->when($this->estado !== '', fn ($q) => $q->where('activo', $this->estado === '1'))
            ->orderBy('titulo')
            ->paginate(10);

        return view('livewire.admin.proveedor.list-proveedor', compact('proveedores'));
    }
}
