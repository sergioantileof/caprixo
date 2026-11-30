<?php

namespace App\Livewire\Admin\Comunicacion;

use App\Jobs\Comunicacion\LanzarCampana;
use App\Models\ComunicacionCampana;
use App\Models\ComunicacionPlantilla;
use App\Services\Comunicaciones\ComunicacionService;
use App\Services\Comunicaciones\Texto;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class ListCampanas extends Component
{
    use WithPagination;

    public string $nombre = '';
    public string $canal = 'email';
    public ?int $plantillaId = null;
    public array $filtros = [];
    public array $extra = [];
    public bool $confirmo = false;

    public function mount(): void
    {
        $this->filtros = ComunicacionService::filtrosPorDefecto();
    }

    public function nueva(): void
    {
        $this->reset(['nombre', 'plantillaId', 'extra', 'confirmo']);
        $this->canal = 'email';
        $this->filtros = ComunicacionService::filtrosPorDefecto();
        $this->resetValidation();
        $this->dispatch('modal', id: 'modalCampana', estado: 'show');
    }

    public function updatedCanal(): void
    {
        $this->plantillaId = null;
        $this->extra = [];
    }

    public function updatedPlantillaId(): void
    {
        $this->extra = [];
    }

    #[Computed]
    public function plantillas()
    {
        return ComunicacionPlantilla::where('canal', $this->canal)->where('activo', true)
            ->when($this->canal === 'whatsapp', fn ($q) => $q->where('wsp_estado', 'APPROVED'))
            ->orderBy('nombre')->get();
    }

    #[Computed]
    public function plantilla(): ?ComunicacionPlantilla
    {
        return $this->plantillaId ? ComunicacionPlantilla::find($this->plantillaId) : null;
    }

    #[Computed]
    public function variablesExtra(): array
    {
        $p = $this->plantilla;
        if (!$p) {
            return [];
        }
        $usadas = $p->canal === 'email' ? Texto::variables($p->contenido . ' ' . $p->asunto) : ($p->variables ?? []);

        return array_values(array_diff($usadas, EnviarIndividual::ESTANDAR));
    }

    /** Cuántos clientes recibirían el envío con los filtros actuales. */
    #[Computed]
    public function destinatarios(): int
    {
        $p = $this->plantilla;

        return app(ComunicacionService::class)->audiencia($this->filtros, $this->canal, $p ? (bool) $p->marketing : true)->count();
    }

    public function lanzar(): void
    {
        $this->validate([
            'nombre'      => ['required', 'string', 'max:120'],
            'plantillaId' => ['required', 'integer', 'exists:comunicacion_plantillas,id'],
            'confirmo'    => ['accepted'],
        ], [
            'nombre.required'      => 'Ponle un nombre a la campaña.',
            'plantillaId.required' => 'Elige una plantilla.',
            'confirmo.accepted'    => 'Confirma que revisaste la audiencia y el mensaje.',
        ]);

        $p = $this->plantilla;
        if (!$p || !$p->activo || ($p->canal === 'whatsapp' && $p->wsp_estado !== 'APPROVED')) {
            $this->addError('plantillaId', 'La plantilla no está disponible para envío.');

            return;
        }
        if ($this->destinatarios === 0) {
            $this->addError('nombre', 'Con estos filtros no hay clientes con permiso para recibir el mensaje.');

            return;
        }

        $c = ComunicacionCampana::create([
            'nombre'          => trim($this->nombre),
            'canal'           => $p->canal,
            'plantilla_id'    => $p->id,
            'filtros'         => $this->filtros,
            'variables_extra' => $this->extra,
            'estado'          => 'procesando',
            'total'           => $this->destinatarios,
            'user_id'         => auth()->id(),
        ]);
        LanzarCampana::dispatch($c->id);

        $this->dispatch('modal', id: 'modalCampana', estado: 'hide');
        $this->dispatch('mensaje', texto: 'Campaña en proceso: los envíos salen de a poco según el ritmo del proveedor.', icono: 'success');
    }

    public function render()
    {
        $conteo = fn (string $col) => DB::table('comunicacion_envios')->selectRaw("COUNT({$col})")->whereColumn('campana_id', 'comunicacion_campanas.id');

        return view('livewire.admin.comunicacion.list-campanas', [
            'campanas' => ComunicacionCampana::with('plantilla')
                ->select('comunicacion_campanas.*')
                ->selectSub($conteo('enviado_at'), 'n_enviados')
                ->selectSub($conteo('entregado_at'), 'n_entregados')
                ->selectSub($conteo('leido_at'), 'n_leidos')
                ->orderByDesc('id')->paginate(15),
        ]);
    }
}
