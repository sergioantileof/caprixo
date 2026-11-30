<?php

namespace App\Livewire\Admin\MateriaPrima;

use App\Livewire\Forms\MateriaPrimaForm;
use App\Models\Proveedor;
use Livewire\Component;

class CrearMateriaPrima extends Component
{
    public MateriaPrimaForm $form;

    public function crearMateriaPrima()
    {
        $this->form->store();

        $this->form->reset();
        $this->dispatch("mensaje", texto:"Materia prima creada exitosamente", icono:"success");
    }

    public function render()
    {
        $proveedores = Proveedor::orderBy('titulo')->get(['id', 'titulo', 'activo']);

        return view('livewire.admin.materia-prima.crear-materia-prima', compact('proveedores'));
    }
}
