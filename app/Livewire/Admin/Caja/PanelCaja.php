<?php

namespace App\Livewire\Admin\Caja;

use App\Models\Caja;
use App\Services\CajaService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/** Barra de caja del usuario: abrir, retirar/ingresar efectivo, ver el turno y cerrar con cuadratura. */
class PanelCaja extends Component
{
    // Apertura
    public string $montoInicial = '';
    public string $notaApertura = '';

    // Movimiento de efectivo
    public string $movTipo = 'retiro';
    public string $movMonto = '';
    public string $movMotivo = '';
    public string $movDetalle = '';

    // Cierre
    public array $declarado = [];
    /** Cantidad de billetes/monedas contados por denominación (clave = valor) */
    public array $conteo = [];
    public string $notaCierre = '';
    public bool $acepto = false;

    // Anulación de venta
    public ?int $anularId = null;
    public string $anularMotivo = '';

    // Avisos con enlace al PDF
    public ?int $ultimoMovimientoId = null;
    public ?int $ultimaCajaCerradaId = null;

    #[Computed]
    public function caja(): ?Caja
    {
        return app(CajaService::class)->abiertaDe((int) Auth::id());
    }

    /** Estado en vivo del turno (ventas por medio, efectivo esperado, retiros...). */
    #[Computed]
    public function turno(): ?array
    {
        return $this->caja ? app(CajaService::class)->resumen($this->caja) : null;
    }

    /** Vista previa del cierre con lo que el cajero va declarando. */
    #[Computed]
    public function cuadre(): ?array
    {
        return $this->caja ? app(CajaService::class)->resumen($this->caja, $this->declarado ?: null) : null;
    }

    #[Computed]
    public function detalle(): array
    {
        $svc = app(CajaService::class);
        if (!$this->caja) {
            return ['ventas' => collect(), 'movimientos' => collect()];
        }

        return [
            'ventas'      => $svc->ventasDelTurno($this->caja->id),
            'movimientos' => $this->caja->movimientos()->orderByDesc('id')->get(),
        ];
    }

    /** Vacía los datos calculados que ya no son válidos después de una operación. */
    /** Se dispara desde la pantalla de ventas: sin esto el panel (componente hijo) no se entera de una venta nueva. */
    #[On('ventaRegistrada')]
    public function alRegistrarVenta(): void
    {
        $this->refrescar();
    }

    private function refrescar(): void
    {
        unset($this->caja, $this->turno, $this->cuadre, $this->detalle);
    }

    /* ----------------------------- Apertura ----------------------------- */

    public function abrir(CajaService $svc): void
    {
        $this->validate([
            'montoInicial' => ['required', 'integer', 'min:0', 'max:100000000'],
            'notaApertura' => ['nullable', 'string', 'max:255'],
        ], [
            'montoInicial.required' => 'Declara el efectivo con el que inicias la caja (puede ser 0).',
            'montoInicial.integer'  => 'Ingresa solo números, sin puntos ni decimales.',
            'montoInicial.min'      => 'El monto no puede ser negativo.',
        ]);

        try {
            $caja = $svc->abrir((int) Auth::id(), (int) $this->montoInicial, $this->notaApertura);
        } catch (DomainException $e) {
            $this->dispatch('mensaje', texto: $e->getMessage(), icono: 'error');

            return;
        }

        $this->reset(['montoInicial', 'notaApertura', 'ultimaCajaCerradaId', 'ultimoMovimientoId']);
        $this->refrescar();
        $this->dispatch('cajaCambiada');
        $this->dispatch('alerta', titulo: "Caja N° {$caja->id} abierta", icono: 'success');
    }

    /* ------------------------ Movimientos de efectivo ------------------------ */

    public function nuevoMovimiento(string $tipo = 'retiro'): void
    {
        $this->resetValidation();
        $this->reset(['movMonto', 'movMotivo', 'movDetalle']);
        $this->movTipo = array_key_exists($tipo, config('caja.movimientos')) ? $tipo : 'retiro';
        $this->dispatch('modal', id: 'modalCajaMovimiento', estado: 'show');
    }

    public function guardarMovimiento(CajaService $svc): void
    {
        $this->validate([
            'movTipo'    => ['required', 'in:' . implode(',', array_keys(config('caja.movimientos')))],
            'movMonto'   => ['required', 'integer', 'min:1', 'max:100000000'],
            'movMotivo'  => ['required', 'string', 'max:120'],
            'movDetalle' => ['nullable', 'string', 'max:255'],
        ], [
            'movMonto.required' => 'Ingresa el monto.',
            'movMonto.integer'  => 'Ingresa solo números, sin puntos ni decimales.',
            'movMonto.min'      => 'El monto debe ser mayor que cero.',
            'movMotivo.required' => 'Indica el motivo.',
        ]);

        try {
            $mov = $svc->registrarMovimiento($this->caja?->id ?? 0, (int) Auth::id(), $this->movTipo, (int) $this->movMonto, $this->movMotivo, $this->movDetalle);
        } catch (DomainException $e) {
            $this->dispatch('mensaje', texto: $e->getMessage(), icono: 'error');

            return;
        }

        $this->ultimoMovimientoId = $mov->id;
        $this->refrescar();
        $this->reset(['movMonto', 'movMotivo', 'movDetalle']);
        $this->dispatch('modal', id: 'modalCajaMovimiento', estado: 'hide');
        $this->dispatch('alerta', titulo: config('caja.movimientos')[$mov->tipo] . " N° {$mov->id} registrado", icono: 'success');
    }

    /* ---------------------------- Detalle y anulación ---------------------------- */

    public function verDetalle(): void
    {
        $this->reset(['anularId', 'anularMotivo']);
        $this->dispatch('modal', id: 'modalCajaDetalle', estado: 'show');
    }

    public function pedirAnular(int $pedidoId): void
    {
        $this->anularId = $pedidoId;
        $this->anularMotivo = '';
        $this->resetValidation();
    }

    public function cancelarAnular(): void
    {
        $this->reset(['anularId', 'anularMotivo']);
    }

    public function anularVenta(CajaService $svc): void
    {
        $this->validate(['anularMotivo' => ['required', 'string', 'min:5', 'max:200']], [
            'anularMotivo.required' => 'Indica el motivo de la anulación.',
            'anularMotivo.min'      => 'Explica el motivo con al menos 5 caracteres.',
        ]);

        try {
            $svc->anularVenta($this->caja?->id ?? 0, (int) Auth::id(), (int) $this->anularId, $this->anularMotivo);
        } catch (DomainException $e) {
            $this->dispatch('mensaje', texto: $e->getMessage(), icono: 'error');

            return;
        }

        $this->reset(['anularId', 'anularMotivo']);
        $this->refrescar();
        $this->dispatch('alerta', titulo: 'Venta anulada', icono: 'success');
    }

    /* --------------------------------- Cierre --------------------------------- */

    public function abrirCierre(): void
    {
        $claves = array_keys($this->turno['cuadratura']['medios'] ?? []);
        $this->declarado = array_fill_keys($claves, '');
        $this->conteo = [];
        $this->reset(['notaCierre', 'acepto']);
        $this->resetValidation();
        $this->dispatch('modal', id: 'modalCajaCierre', estado: 'show');
    }

    /** Total en pesos del conteo de billetes y monedas. */
    #[Computed]
    public function conteoTotal(): int
    {
        return (int) (CajaService::normalizarConteo($this->conteo)['total'] ?? 0);
    }

    #[Computed]
    public function conteoUsado(): bool
    {
        return CajaService::normalizarConteo($this->conteo) !== null;
    }

    /** Al contar billetes y monedas, el efectivo declarado se calcula solo. */
    public function updatedConteo(): void
    {
        $this->declarado['efectivo'] = $this->conteoUsado ? (string) $this->conteoTotal : '';
    }

    public function limpiarConteo(): void
    {
        $this->conteo = [];
        $this->declarado['efectivo'] = '';
    }

    public function cerrar(CajaService $svc): void
    {
        $this->validate([
            'conteo'      => ['nullable', 'array'],
            'conteo.*'    => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'declarado'   => ['required', 'array'],
            'declarado.*' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'notaCierre'  => ['nullable', 'string', 'max:500'],
            'acepto'      => ['accepted'],
        ], [
            'conteo.*.integer'     => 'La cantidad debe ser un número entero.',
            'conteo.*.min'         => 'La cantidad no puede ser negativa.',
            'declarado.*.required' => 'Declara el monto contado (puede ser 0).',
            'declarado.*.integer'  => 'Solo números, sin puntos ni decimales.',
            'declarado.*.min'      => 'No puede ser negativo.',
            'acepto.accepted'      => 'Marca la casilla para aceptar la cuadratura.',
        ]);

        try {
            $caja = $svc->cerrar($this->caja?->id ?? 0, (int) Auth::id(), $this->declarado, $this->notaCierre, $this->conteo ?: null);
        } catch (DomainException $e) {
            $this->dispatch('mensaje', texto: $e->getMessage(), icono: 'error');

            return;
        }

        $this->ultimaCajaCerradaId = $caja->id;
        $this->refrescar();
        $this->reset(['declarado', 'conteo', 'notaCierre', 'acepto', 'ultimoMovimientoId']);
        $this->dispatch('modal', id: 'modalCajaCierre', estado: 'hide');
        $this->dispatch('cajaCambiada');
        $this->dispatch('alerta', titulo: "Caja N° {$caja->id} cerrada", icono: 'success');
    }

    public function render()
    {
        return view('livewire.admin.caja.panel-caja');
    }
}
