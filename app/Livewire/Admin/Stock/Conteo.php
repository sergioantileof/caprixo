<?php

namespace App\Livewire\Admin\Stock;

use App\Services\StockService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class Conteo extends Component
{
    #[Url(as: 'q', except: '')]
    public string $busqueda = '';
    #[Url(except: '')]
    public string $tipo = '';
    #[Url(except: false)]
    public bool $soloSinConteo = false;

    /** clave => cantidad contada (texto del input) */
    public array $conteos = [];

    #[Computed]
    public function filas(): Collection
    {
        $q = mb_strtolower(trim($this->busqueda));

        return collect(StockService::resumen())
            ->when($this->tipo !== '', fn ($c) => $c->where('categoria', $this->tipo))
            ->when($this->soloSinConteo, fn ($c) => $c->where('inicializado', false))
            ->when($q !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower($r['nombre']), $q)))
            ->values();
    }

    public function guardar(): void
    {
        $conteos = array_filter($this->conteos, fn ($v) => $v !== null && trim((string) $v) !== '');

        if (!$conteos) {
            $this->dispatch('mensaje', texto: 'Ingresa al menos un conteo.', icono: 'error');

            return;
        }

        $this->validate([
            'conteos.*' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'conteos.*.numeric' => 'Debe ser un número.',
            'conteos.*.min'     => 'No puede ser negativo.',
        ]);

        $iniciales = $ajustes = $sinCambio = 0;
        try {
            foreach ($conteos as $clave => $valor) {
                match (StockService::contar((string) $clave, (float) $valor)) {
                    'inicial' => $iniciales++,
                    'ajuste'  => $ajustes++,
                    default   => $sinCambio++,
                };
                StockService::olvidar();
            }
        } catch (\Throwable $e) {
            $this->dispatch('mensaje', texto: 'Se produjo un error: ' . $e->getMessage(), icono: 'error');

            return;
        }

        $this->reset('conteos');
        unset($this->filas);
        $this->dispatch('mensaje', texto: "Conteo guardado: $iniciales iniciales, $ajustes ajustes, $sinCambio sin diferencia.", icono: 'success');
    }

    public function render()
    {
        return view('livewire.admin.stock.conteo');
    }
}
