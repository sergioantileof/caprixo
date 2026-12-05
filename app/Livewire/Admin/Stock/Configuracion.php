<?php

namespace App\Livewire\Admin\Stock;

use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Url;
use Livewire\Component;

class Configuracion extends Component
{
    #[Url(as: 'q', except: '')]
    public string $busqueda = '';

    /** clave => ['tipo' => insumo|reventa|producto, 'subproducto_id' => '', 'minimo' => ''] */
    public array $cfg = [];
    /** receta_id => subproducto_id ('' = sin vincular) */
    public array $vinculos = [];

    public function mount(): void
    {
        $this->cargar();
    }

    private function cargar(): void
    {
        $this->cfg = [];
        foreach (StockService::resumen() as $clave => $r) {
            $this->cfg[$clave] = [
                'tipo'           => $r['tipo'],
                'subproducto_id' => $r['tipo'] === 'reventa' ? (string) $r['subproducto_id'] : '',
                'minimo'         => (string) ($r['minimo'] + 0),
            ];
        }

        $this->vinculos = [];
        if ($this->recetasDisponibles()) {
            foreach (DB::table('recetas')->get(['id', 'subproducto_id']) as $r) {
                $this->vinculos[$r->id] = (string) ($r->subproducto_id ?? '');
            }
        }
    }

    private function recetasDisponibles(): bool
    {
        return Schema::hasTable('recetas') && Schema::hasColumn('recetas', 'subproducto_id');
    }

    public function guardarItems(): void
    {
        $this->validate([
            'cfg.*.tipo'           => ['required', 'in:insumo,reventa,producto'],
            'cfg.*.subproducto_id' => ['nullable', 'integer', 'exists:subproductos,id'],
            'cfg.*.minimo'         => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'cfg.*.minimo.numeric' => 'El stock mínimo debe ser un número.',
            'cfg.*.minimo.min'     => 'El stock mínimo no puede ser negativo.',
        ]);

        // Un subproducto solo puede estar vinculado a una materia prima de reventa
        $usados = [];
        foreach ($this->cfg as $clave => $c) {
            if (str_starts_with($clave, 'mp-') && $c['tipo'] === 'reventa') {
                if ($c['subproducto_id'] === '' || $c['subproducto_id'] === null) {
                    $this->dispatch('mensaje', texto: 'Una materia prima de reventa necesita un subproducto vinculado (' . $clave . ').', icono: 'error');

                    return;
                }
                if (isset($usados[$c['subproducto_id']])) {
                    $this->dispatch('mensaje', texto: 'Un subproducto no puede estar vinculado a dos materias primas.', icono: 'error');

                    return;
                }
                $usados[$c['subproducto_id']] = $clave;
            }
        }

        $actual = StockService::resumen();
        $cambios = 0;

        DB::transaction(function () use ($actual, &$cambios) {
            foreach ($this->cfg as $clave => $c) {
                $r = $actual[$clave] ?? null;
                if (!$r) {
                    continue;
                }
                $minimo = $c['minimo'] === '' || $c['minimo'] === null ? 0 : round((float) $c['minimo'], 3);

                if (str_starts_with($clave, 'mp-')) {
                    $tipo = $c['tipo'] === 'reventa' ? 'reventa' : 'insumo';
                    $sp = $tipo === 'reventa' ? (int) $c['subproducto_id'] : null;
                    if ($tipo !== $r['tipo'] || $sp !== $r['subproducto_id'] || abs($minimo - $r['minimo']) > 0.0004) {
                        $cambio = ['tipo' => $tipo, 'subproducto_id' => $sp, 'stock_minimo' => $minimo, 'updated_at' => now()];
                        // La categoría acompaña al tipo de control: reventa = «Producto (se revende)»
                        if ($tipo === 'reventa') {
                            $cambio['categoria'] = 'subproducto';
                        } elseif (($r['categoria'] ?? '') === 'subproducto') {
                            $cambio['categoria'] = 'materia prima';
                        }
                        DB::table('materia_primas')->where('id', $r['id'])->update($cambio);
                        $cambios++;
                    }
                } elseif (abs($minimo - $r['minimo']) > 0.0004) {
                    DB::table('subproductos')->where('id', $r['id'])->update(['stock_minimo' => $minimo, 'updated_at' => now()]);
                    $cambios++;
                }
            }
        });

        StockService::olvidar();
        $this->cargar();
        $this->dispatch('mensaje', texto: $cambios ? "Configuración guardada ($cambios ítems actualizados)." : 'No había cambios que guardar.', icono: 'success');
    }

    public function guardarRecetas(): void
    {
        if (!$this->recetasDisponibles()) {
            return;
        }

        $usados = [];
        foreach ($this->vinculos as $recetaId => $spId) {
            if ($spId === '' || $spId === null) {
                continue;
            }
            if (!DB::table('subproductos')->where('id', (int) $spId)->exists()) {
                $this->dispatch('mensaje', texto: 'El subproducto elegido no existe.', icono: 'error');

                return;
            }
            if (isset($usados[$spId])) {
                $this->dispatch('mensaje', texto: 'Cada subproducto puede tener una sola receta vinculada.', icono: 'error');

                return;
            }
            $usados[$spId] = $recetaId;
        }

        DB::transaction(function () {
            foreach ($this->vinculos as $recetaId => $spId) {
                DB::table('recetas')->where('id', (int) $recetaId)->update([
                    'subproducto_id' => ($spId === '' || $spId === null) ? null : (int) $spId,
                ]);
            }
        });

        StockService::olvidar();
        $this->dispatch('mensaje', texto: 'Recetas vinculadas. Desde ahora cada venta descuenta sus ingredientes.', icono: 'success');
    }

    public function render()
    {
        $q = mb_strtolower(trim($this->busqueda));
        $items = collect(StockService::resumen())
            ->when($q !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower($r['nombre']), $q)));

        $subproductos = DB::table('subproductos as s')
            ->join('productos as p', 'p.id', '=', 's.producto_id')
            ->orderBy('p.titulo')->orderBy('s.subtitulo')
            ->get(['s.id', 's.subtitulo', 'p.titulo as producto'])
            ->map(fn ($s) => ['id' => $s->id, 'nombre' => ucwords($s->producto . ' ' . $s->subtitulo)]);

        $recetas = $this->recetasDisponibles()
            ? DB::table('recetas')->orderBy('titulo')->get(['id', 'titulo', 'rendimiento', 'unidad_rendimiento'])
            : collect();

        return view('livewire.admin.stock.configuracion', compact('items', 'subproductos', 'recetas'));
    }
}
