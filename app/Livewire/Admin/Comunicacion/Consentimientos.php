<?php

namespace App\Livewire\Admin\Comunicacion;

use App\Models\User;
use App\Services\Comunicaciones\ComunicacionService;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Consentimientos extends Component
{
    use WithPagination;

    #[Url(except: '')] public string $busqueda = '';
    #[Url(except: '')] public string $filtro = '';

    public function updated($p): void
    {
        $this->resetPage();
    }

    /** Alterna el permiso: registra opt-in o baja. Solo debe usarse con consentimiento real del cliente. */
    public function alternar(int $userId, string $canal, ComunicacionService $svc): void
    {
        if (!in_array($canal, ['email', 'whatsapp'], true)) {
            return;
        }
        $u = User::findOrFail($userId);
        $p = \App\Models\ComunicacionPreferencia::where("user_id", $u->id)->first();
        $ok = $p ? (bool) ($canal === 'email' ? $p->email_ok : $p->wsp_ok) : false;

        $ok ? $svc->darDeBaja($u, $canal, 'Baja manual por ' . auth()->user()?->name) : $svc->darDeAlta($u, $canal, 'admin');
    }

    public function render()
    {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], mb_strtolower(trim($this->busqueda))) . '%';

        $usuarios = User::query()
            ->leftJoin('comunicacion_preferencias as cp', 'cp.user_id', '=', 'users.id')
            ->select('users.*', 'cp.email_ok', 'cp.wsp_ok', 'cp.baja_email_at', 'cp.baja_wsp_at')
            ->when(trim($this->busqueda) !== '', fn ($q) => $q->where(fn ($w) => $w->whereRaw('LOWER(users.name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(users.lastname) LIKE ?', [$like])->orWhereRaw('LOWER(users.email) LIKE ?', [$like])->orWhere('users.celular', 'like', $like)))
            ->when($this->filtro === 'email', fn ($q) => $q->where('cp.email_ok', true))
            ->when($this->filtro === 'whatsapp', fn ($q) => $q->where('cp.wsp_ok', true))
            ->when($this->filtro === 'bajas', fn ($q) => $q->where(fn ($w) => $w->whereNotNull('cp.baja_email_at')->orWhereNotNull('cp.baja_wsp_at')))
            ->when($this->filtro === 'sin', fn ($q) => $q->where(fn ($w) => $w->whereNull('cp.user_id')->orWhere(fn ($x) => $x->where('cp.email_ok', false)->where('cp.wsp_ok', false))))
            ->orderBy('users.name')->paginate(25);

        return view('livewire.admin.comunicacion.consentimientos', compact('usuarios'));
    }
}
