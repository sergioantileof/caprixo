<?php

namespace App\Livewire\Admin\Receta;

use App\Livewire\Forms\RecetaForm;
use App\Models\MateriaPrima;
use App\Models\Receta;
use App\Services\RecetaCostoService;
use Livewire\Attributes\Computed;
use Livewire\Component;

class FormReceta extends Component
{
    public RecetaForm $form;

    public ?int $recetaId = null;

    public function mount(?int $recetaId = null)
    {
        $this->recetaId = $recetaId;

        if ($recetaId) {
            $this->form->setReceta(Receta::with(['ingredientes', 'pasos'])->findOrFail($recetaId));
        } else {
            $this->form->iniciar();
        }
    }

    public function agregarIngrediente()
    {
        $this->form->agregarIngrediente();
    }

    public function quitarIngrediente(int $indice)
    {
        $this->form->quitarIngrediente($indice);
    }

    public function agregarPaso()
    {
        $this->form->agregarPaso();
    }

    public function quitarPaso(int $indice)
    {
        $this->form->quitarPaso($indice);
    }

    public function moverPaso(int $indice, int $delta)
    {
        $this->form->moverPaso($indice, $delta);
    }

    /** Al elegir una materia prima se propone su unidad de uso (kilo → gramos). */
    public function updated($propiedad)
    {
        if (preg_match('/^form\.ingredientes\.(\d+)\.materia_prima_id$/', $propiedad, $m)) {
            $i = (int) $m[1];
            $materia = MateriaPrima::find($this->form->ingredientes[$i]['materia_prima_id'] ?? null);
            $unidades = $materia ? RecetaCostoService::unidadesPermitidas($materia->formato) : [];
            $this->form->ingredientes[$i]['unidad'] = $unidades ? array_key_first($unidades) : '';
        }
    }

    public function guardarReceta()
    {
        if ($this->recetaId) {
            $this->form->update();
            $this->dispatch("mensaje", texto:"Receta actualizada exitosamente", icono:"success");
        } else {
            $this->form->store();
            $this->form->iniciar();
            $this->dispatch("mensaje", texto:"Receta creada exitosamente", icono:"success");
        }
    }

    #[Computed]
    public function calculo(): array
    {
        return $this->form->calculo();
    }

    #[Computed]
    public function materias()
    {
        $seleccionadas = collect($this->form->ingredientes)->pluck('materia_prima_id')->filter()->all();

        return MateriaPrima::where(fn ($q) => $q->where('estado_id', 1)->orWhereIn('id', $seleccionadas))
            ->orderBy('titulo')
            ->get(['id', 'titulo', 'formato', 'cantidad', 'neto']);
    }

    public function render()
    {
        return view('livewire.admin.receta.form-receta');
    }
}
