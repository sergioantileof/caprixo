<?php

namespace App\Livewire\Admin\Comunicacion;

use App\Jobs\Comunicacion\EnviarComunicacion;
use App\Models\ComunicacionPlantilla;
use App\Models\WspConversacion;
use App\Models\WspMensaje;
use App\Services\Comunicaciones\ComunicacionService;
use App\Services\Comunicaciones\WhatsappCloudService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Chat de WhatsApp con polling: la lista y los mensajes se refrescan cada pocos segundos. */
class Chat extends Component
{
    #[Url(as: 'c', except: null)]
    public ?int $conversacionId = null;

    public string $busqueda = '';
    public bool $soloNoLeidos = false;
    public string $texto = '';
    public ?int $plantillaId = null;

    public function mount(?int $conversacionId = null): void
    {
        $this->conversacionId = $conversacionId ?? $this->conversacionId;
        if ($this->conversacionId) {
            $this->abrir($this->conversacionId);
        }
    }

    public function abrir(int $id): void
    {
        $c = WspConversacion::findOrFail($id);
        $this->conversacionId = $c->id;
        $this->reset(['texto', 'plantillaId']);

        if ($c->no_leidos > 0) {
            $ultimo = WspMensaje::where('conversacion_id', $c->id)->where('direccion', 'entrante')->orderByDesc('id')->value('wamid');
            $c->update(['no_leidos' => 0]);
            if ($ultimo) {
                try {
                    app(WhatsappCloudService::class)->marcarLeido($ultimo); // doble check azul para el cliente
                } catch (\Throwable $e) {
                    // no es crítico
                }
            }
        }
    }

    #[Computed]
    public function conversaciones()
    {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], mb_strtolower(trim($this->busqueda))) . '%';

        return WspConversacion::with('usuario')
            ->when($this->soloNoLeidos, fn ($q) => $q->where('no_leidos', '>', 0))
            ->when(trim($this->busqueda) !== '', fn ($q) => $q->where(fn ($w) => $w->where('telefono', 'like', $like)
                ->orWhereRaw('LOWER(nombre_contacto) LIKE ?', [$like])
                ->orWhereHas('usuario', fn ($u) => $u->whereRaw('LOWER(name) LIKE ?', [$like])->orWhereRaw('LOWER(lastname) LIKE ?', [$like]))))
            ->orderByDesc('ultimo_mensaje_at')->limit(60)->get();
    }

    #[Computed]
    public function conversacion(): ?WspConversacion
    {
        return $this->conversacionId ? WspConversacion::with('usuario')->find($this->conversacionId) : null;
    }

    #[Computed]
    public function mensajes()
    {
        return $this->conversacionId
            ? WspMensaje::where('conversacion_id', $this->conversacionId)->orderByDesc('id')->limit(150)->get()->reverse()->values()
            : collect();
    }

    #[Computed]
    public function plantillas()
    {
        return ComunicacionPlantilla::where('canal', 'whatsapp')->where('activo', true)->where('wsp_estado', 'APPROVED')->orderBy('nombre')->get();
    }

    public function enviar(ComunicacionService $svc): void
    {
        $c = $this->conversacion;
        $t = trim($this->texto);
        if (!$c || $t === '') {
            return;
        }
        if (mb_strlen($t) > 4000) {
            $this->addError('texto', 'Máximo 4000 caracteres.');

            return;
        }

        try {
            $svc->enviarChat($c, $t, auth()->id());
            $this->texto = '';
            $this->resetErrorBag();
        } catch (\Throwable $e) {
            $this->addError('texto', $e->getMessage());
        }
    }

    /** Fuera de las 24 h solo se puede iniciar con una plantilla aprobada. */
    public function enviarPlantilla(ComunicacionService $svc): void
    {
        $c = $this->conversacion;
        $p = $this->plantillaId ? ComunicacionPlantilla::find($this->plantillaId) : null;
        if (!$c || !$p) {
            return;
        }
        if (!$c->usuario) {
            $this->addError('plantillaId', 'Este número no está asociado a un cliente; no se pueden completar las variables.');

            return;
        }

        $envio = $svc->crearEnvio($c->usuario, $p, [], 'individual', null, auth()->id());
        if ($envio->estado === 'cancelado') {
            $this->addError('plantillaId', $envio->error);

            return;
        }
        EnviarComunicacion::dispatch($envio->id);
        $this->plantillaId = null;
        $this->resetErrorBag();
        $this->dispatch('mensaje', texto: 'Plantilla en cola', icono: 'success');
    }

    public function render()
    {
        // El polling también debe descontar lo leído mientras la conversación está abierta
        if ($this->conversacionId) {
            WspConversacion::where('id', $this->conversacionId)->where('no_leidos', '>', 0)->update(['no_leidos' => 0]);
        }

        return view('livewire.admin.comunicacion.chat');
    }
}
