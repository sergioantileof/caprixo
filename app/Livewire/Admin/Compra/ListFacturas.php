<?php

namespace App\Livewire\Admin\Compra;

use App\Jobs\Facturas\ProcesarFacturaCarga;
use App\Models\FacturaCarga;
use App\Services\Facturas\FacturaAprobacionService;
use App\Services\Facturas\FacturaCargaService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

/** Facturas pre-cargadas: lista, estados y monitoreo del proceso de transcripción. */
class ListFacturas extends Component
{
    use WithPagination;

    #[Url(as: 'e', except: '')] public string $estado = '';
    #[Url(as: 'q', except: '')] public string $buscar = '';
    #[Url(as: 'd', except: '')] public string $desde = '';
    #[Url(as: 'h', except: '')] public string $hasta = '';

    public ?int $rechazarId = null;
    public string $rechazoMotivo = '';

    public function updated($prop): void
    {
        if (in_array($prop, ['estado', 'buscar', 'desde', 'hasta'], true)) {
            $this->resetPage();
        }
    }

    public function filtrarEstado(string $estado): void
    {
        $this->estado = $this->estado === $estado ? '' : $estado;
        $this->resetPage();
    }

    #[Computed]
    public function contadores(): array
    {
        $base = DB::table('facturas_cargas')->selectRaw('estado, COUNT(*) AS n')->groupBy('estado')->pluck('n', 'estado')->all();
        $hoy = DB::table('facturas_cargas')->whereDate('created_at', today())->count();
        $prom = (int) DB::table('facturas_cargas')->whereNotNull('duracion_ms')->where('created_at', '>=', now()->subDays(7))->avg('duracion_ms');
        $enCola = FacturaCarga::where('estado', FacturaCarga::EN_COLA)->orderBy('id')->first();

        return [
            'por_estado' => $base,
            'hoy'        => $hoy,
            'promedio_s' => round($prom / 1000, 1),
            'atascadas'  => app(FacturaCargaService::class)->atascadas()->count(),
            // en cola hace más de 2 minutos: probablemente no hay un worker corriendo
            'cola_detenida' => $enCola && $enCola->created_at->lt(now()->subMinutes(2)),
            'tokens_hoy' => (int) DB::table('facturas_cargas')->whereDate('created_at', today())->sum(DB::raw('COALESCE(tokens_entrada,0) + COALESCE(tokens_salida,0)')),
        ];
    }

    #[Computed]
    public function hayEnProceso(): bool
    {
        return FacturaCarga::whereIn('estado', [FacturaCarga::EN_COLA, FacturaCarga::PROCESANDO])->exists();
    }

    public function reintentar(int $id, FacturaCargaService $svc): void
    {
        try {
            $svc->reintentar(FacturaCarga::findOrFail($id), (int) Auth::id());
            $this->dispatch('mensaje', texto: 'Reenviada a la cola.', icono: 'success');
        } catch (DomainException $e) {
            $this->dispatch('mensaje', texto: $e->getMessage(), icono: 'error');
        }
        unset($this->contadores);
    }

    /** Transcribe en este mismo momento (sirve cuando no hay un worker de cola corriendo). */
    public function procesarAhora(int $id, FacturaCargaService $svc): void
    {
        try {
            @set_time_limit(200); // la llamada a la IA puede tardar más que el límite habitual de PHP
            $c = FacturaCarga::findOrFail($id);
            if (in_array($c->estado, [FacturaCarga::ERROR, FacturaCarga::PROCESANDO], true)) {
                $c->update(['estado' => FacturaCarga::EN_COLA, 'intentos' => 0]);
            }
            ProcesarFacturaCarga::dispatchSync($c->id);
            $this->dispatch('mensaje', texto: 'Procesada.', icono: 'success');
        } catch (Throwable $e) {
            report($e);
            $this->dispatch('mensaje', texto: 'No se pudo procesar: ' . mb_substr($e->getMessage(), 0, 150), icono: 'error');
        }
        unset($this->contadores);
    }

    public function reintentarAtascadas(FacturaCargaService $svc): void
    {
        $n = 0;
        foreach ($svc->atascadas() as $c) {
            $svc->reintentar($c, (int) Auth::id());
            $n++;
        }
        $this->dispatch('mensaje', texto: $n . ' carga(s) reenviadas a la cola.', icono: 'success');
        unset($this->contadores);
    }

    public function pedirRechazo(int $id): void
    {
        $this->rechazarId = $id;
        $this->rechazoMotivo = '';
        $this->dispatch('modal', id: 'modalRechazarFactura', estado: 'show');
    }

    public function rechazar(FacturaAprobacionService $svc): void
    {
        try {
            $svc->rechazar(FacturaCarga::findOrFail($this->rechazarId), (int) Auth::id(), $this->rechazoMotivo);
            $this->dispatch('modal', id: 'modalRechazarFactura', estado: 'hide');
            $this->dispatch('mensaje', texto: 'Factura rechazada.', icono: 'success');
            $this->reset(['rechazarId', 'rechazoMotivo']);
        } catch (DomainException $e) {
            $this->dispatch('mensaje', texto: $e->getMessage(), icono: 'error');
        }
        unset($this->contadores);
    }

    public function render()
    {
        $q = FacturaCarga::with(['usuario', 'proveedor', 'compra'])
            ->when($this->estado !== '', fn ($q) => $q->where('estado', $this->estado))
            ->when($this->buscar !== '', function ($q) {
                $t = mb_strtolower(trim($this->buscar));
                $num = preg_replace('/\D/', '', $t);
                $q->where(function ($w) use ($t, $num) {
                    $w->whereRaw('LOWER(proveedor_nombre) LIKE ?', ['%' . $t . '%'])->orWhereRaw('LOWER(archivo_nombre) LIKE ?', ['%' . $t . '%']);
                    if ($num !== '') {
                        $w->orWhere('numero_documento', (int) $num)->orWhere('proveedor_rut', (int) $num);
                    }
                });
            })
            ->when($this->desde !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->desde))
            ->when($this->hasta !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->hasta))
            ->orderByDesc('id');

        return view('livewire.admin.compra.list-facturas', ['cargas' => $q->paginate(20)->withQueryString()]);
    }
}
