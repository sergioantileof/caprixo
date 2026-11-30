<?php

namespace App\Livewire\Admin\Comunicacion;

use App\Models\ComunicacionCampana;
use App\Models\ComunicacionEnvio;
use Livewire\Component;
use Livewire\WithPagination;

class DetalleCampana extends Component
{
    use WithPagination;

    public int $campanaId;
    public string $estado = '';

    public function updatedEstado(): void
    {
        $this->resetPage();
    }

    /** Cancela lo que aún no salió (el job lo ignora porque ya no está «en cola»). */
    public function cancelarPendientes(): void
    {
        $n = ComunicacionEnvio::where('campana_id', $this->campanaId)->where('estado', 'en_cola')
            ->update(['estado' => 'cancelado', 'error' => 'Cancelado manualmente']);
        $this->dispatch('mensaje', texto: "{$n} envíos pendientes cancelados", icono: 'success');
    }

    public function render()
    {
        $c = ComunicacionCampana::with('plantilla')->findOrFail($this->campanaId);
        $q = ComunicacionEnvio::where('campana_id', $c->id);

        $r = (clone $q)->selectRaw("COUNT(*) t, COUNT(enviado_at) e, COUNT(entregado_at) d, COUNT(leido_at) l,
            COALESCE(SUM(CASE WHEN estado IN ('fallido','rebotado') THEN 1 ELSE 0 END),0) f,
            COALESCE(SUM(CASE WHEN estado = 'cancelado' THEN 1 ELSE 0 END),0) c,
            COALESCE(SUM(CASE WHEN estado = 'en_cola' THEN 1 ELSE 0 END),0) p")->first();

        return view('livewire.admin.comunicacion.detalle-campana', [
            'c'      => $c,
            'r'      => $r,
            'envios' => $q->with('usuario')->when($this->estado, fn ($x) => $x->where('estado', $this->estado))->orderByDesc('id')->paginate(25),
        ]);
    }
}
