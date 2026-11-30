<?php

namespace App\Livewire\Admin\Comunicacion;

use App\Livewire\Forms\PlantillaForm;
use App\Models\ComunicacionPlantilla;
use App\Services\Comunicaciones\WhatsappCloudService;
use Livewire\Attributes\Url;
use Livewire\Component;

class ListPlantillas extends Component
{
    public PlantillaForm $form;

    #[Url(except: '')]
    public string $canal = '';

    public function nueva(string $canal = 'email'): void
    {
        $this->form->reset();
        $this->form->resetValidation();
        $this->form->canal = $canal;
        $this->dispatch('modal', id: 'modalPlantilla', estado: 'show');
    }

    public function editar(int $id): void
    {
        $this->form->resetValidation();
        $this->form->setPlantilla(ComunicacionPlantilla::findOrFail($id));
        $this->dispatch('modal', id: 'modalPlantilla', estado: 'show');
    }

    public function guardar(): void
    {
        $editando = (bool) $this->form->id;
        $this->form->guardar();
        $this->form->reset();
        $this->dispatch('modal', id: 'modalPlantilla', estado: 'hide');
        $this->dispatch('mensaje', texto: $editando ? 'Plantilla actualizada' : 'Plantilla creada', icono: 'success');
    }

    public function cambiarEstado(int $id): void
    {
        $p = ComunicacionPlantilla::findOrFail($id);
        $p->update(['activo' => !$p->activo]);
    }

    /** Trae de Meta el estado (APPROVED, REJECTED...) de las plantillas de WhatsApp ya registradas aquí. */
    public function sincronizarMeta(WhatsappCloudService $wsp): void
    {
        try {
            $remotas = collect($wsp->listarPlantillas())->keyBy(fn ($t) => $t['name'] . '|' . $t['language']);
        } catch (\Throwable $e) {
            $this->dispatch('mensaje', texto: 'No se pudo sincronizar: ' . $e->getMessage(), icono: 'error');

            return;
        }

        $n = 0;
        foreach (ComunicacionPlantilla::where('canal', 'whatsapp')->get() as $p) {
            $r = $remotas->get($p->wsp_nombre . '|' . $p->wsp_idioma);
            if ($r) {
                $p->update(['wsp_estado' => $r['status'] ?? $p->wsp_estado, 'wsp_categoria' => $r['category'] ?? $p->wsp_categoria]);
                $n++;
            }
        }
        $sinCrear = $remotas->count() - $n;

        $this->dispatch('mensaje', texto: "Sincronizadas {$n} plantillas con Meta" . ($sinCrear > 0 ? " ({$sinCrear} de Meta no existen aquí)" : ''), icono: 'success');
    }

    public function render()
    {
        return view('livewire.admin.comunicacion.list-plantillas', [
            'plantillas' => ComunicacionPlantilla::when($this->canal, fn ($q) => $q->where('canal', $this->canal))
                ->orderBy('canal')->orderBy('nombre')->get(),
        ]);
    }
}
