<?php

namespace App\Livewire\Admin\Comunicacion;

use App\Jobs\Comunicacion\EnviarComunicacion;
use App\Models\ComunicacionPlantilla;
use App\Models\User;
use App\Services\Comunicaciones\ComunicacionService;
use App\Services\Comunicaciones\Texto;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class EnviarIndividual extends Component
{
    public const ESTANDAR = ['nombre', 'apellido', 'nombre_completo', 'codigo', 'email', 'celular', 'link_baja'];

    public string $busqueda = '';
    #[Url(as: 'cliente', except: null)]
    public ?int $userId = null;
    public string $canal = 'email';
    public ?int $plantillaId = null;
    /** @var array<string,string> */
    public array $extra = [];

    public function updatedCanal(): void
    {
        $this->plantillaId = null;
        $this->extra = [];
    }

    public function updatedPlantillaId(): void
    {
        $this->extra = [];
    }

    public function elegir(int $id): void
    {
        $this->userId = $id;
        $this->busqueda = '';
    }

    public function cambiarCliente(): void
    {
        $this->userId = null;
    }

    #[Computed]
    public function resultados()
    {
        $t = mb_strtolower(trim($this->busqueda));
        if (mb_strlen($t) < 2) {
            return collect();
        }
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $t) . '%';

        return User::where(fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', [$like])->orWhereRaw('LOWER(lastname) LIKE ?', [$like])
            ->orWhereRaw('LOWER(email) LIKE ?', [$like])->orWhere('celular', 'like', $like)->orWhere('codigo', 'like', $like))
            ->orderBy('name')->limit(8)->get();
    }

    #[Computed]
    public function cliente(): ?User
    {
        return $this->userId ? User::find($this->userId) : null;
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

    /** Variables de la plantilla que no salen del cliente y hay que escribir a mano. */
    #[Computed]
    public function variablesExtra(): array
    {
        $p = $this->plantilla;
        if (!$p) {
            return [];
        }
        $usadas = $p->canal === 'email' ? Texto::variables($p->contenido . ' ' . $p->asunto) : ($p->variables ?? []);

        return array_values(array_diff($usadas, self::ESTANDAR));
    }

    /** @return array{destino: ?string, bloqueo: ?string, asunto: ?string, cuerpo: ?string} */
    #[Computed]
    public function vista(): array
    {
        $u = $this->cliente;
        $p = $this->plantilla;
        if (!$u || !$p) {
            return ['destino' => null, 'bloqueo' => null, 'asunto' => null, 'cuerpo' => null];
        }
        $svc = app(ComunicacionService::class);
        $vars = $svc->variablesUsuario($u, $this->extra);
        $destino = $svc->destino($u, $p->canal);

        return [
            'destino' => $destino,
            'bloqueo' => $destino ? $svc->bloqueo($u, $p->canal, (bool) $p->marketing) : ($p->canal === 'email' ? 'El cliente no tiene un email válido' : 'El cliente no tiene un celular válido para WhatsApp'),
            'asunto'  => $p->canal === 'email' ? Texto::render((string) $p->asunto, $vars) : null,
            'cuerpo'  => $p->canal === 'email' ? Texto::render($p->contenido, $vars, true) : Texto::cuerpoWsp($p->contenido, Texto::parametrosWsp($p->variables ?? [], $vars)),
        ];
    }

    public function enviar(ComunicacionService $svc): void
    {
        $u = $this->cliente;
        $p = $this->plantilla;
        if (!$u || !$p) {
            return;
        }

        $envio = $svc->crearEnvio($u, $p, $this->extra, 'individual', null, auth()->id());

        if ($envio->estado === 'cancelado') {
            $this->dispatch('mensaje', texto: 'No se envió: ' . $envio->error, icono: 'error');

            return;
        }

        EnviarComunicacion::dispatch($envio->id);
        $this->dispatch('mensaje', texto: 'Envío en cola. Revisa su estado en el Historial.', icono: 'success');
        $this->reset(['plantillaId', 'extra']);
    }

    public function render()
    {
        return view('livewire.admin.comunicacion.enviar-individual');
    }
}
