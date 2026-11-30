<?php

namespace App\Livewire\Admin\Comunicacion;

use App\Models\ComunicacionEnvio;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Historial extends Component
{
    use WithPagination;

    #[Url(except: '')] public string $busqueda = '';
    #[Url(except: '')] public string $canal = '';
    #[Url(except: '')] public string $estado = '';
    #[Url(except: '')] public string $tipo = '';
    #[Url(except: '')] public string $desde = '';
    #[Url(except: '')] public string $hasta = '';
    #[Url(as: 'cliente', except: null)] public ?int $userId = null;

    public function updated($p): void
    {
        $this->resetPage();
    }

    public function limpiar(): void
    {
        $this->reset(['busqueda', 'canal', 'estado', 'tipo', 'desde', 'hasta', 'userId']);
        $this->resetPage();
    }

    public function render()
    {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], mb_strtolower(trim($this->busqueda))) . '%';

        $envios = ComunicacionEnvio::with(['usuario', 'plantilla'])
            ->when($this->userId, fn ($q) => $q->where('user_id', $this->userId))
            ->when($this->canal, fn ($q) => $q->where('canal', $this->canal))
            ->when($this->estado, fn ($q) => $q->where('estado', $this->estado))
            ->when($this->tipo, fn ($q) => $q->where('tipo', $this->tipo))
            ->when($this->desde, fn ($q) => $q->where('created_at', '>=', $this->desde . ' 00:00:00'))
            ->when($this->hasta, fn ($q) => $q->where('created_at', '<=', $this->hasta . ' 23:59:59'))
            ->when(trim($this->busqueda) !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereRaw('LOWER(destino) LIKE ?', [$like])
                ->orWhereRaw('LOWER(asunto) LIKE ?', [$like])
                ->orWhereHas('usuario', fn ($u) => $u->whereRaw('LOWER(name) LIKE ?', [$like])->orWhereRaw('LOWER(lastname) LIKE ?', [$like]))))
            ->orderByDesc('id')->paginate(25);

        return view('livewire.admin.comunicacion.historial', compact('envios'));
    }
}
