<?php

namespace App\Livewire\Admin\Pedido;

use App\Services\Pedidos\PedidoEdicionService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class EditarPedido extends Component
{
    #[Url(as: 'p', except: null)]
    public ?int $pedidoId = null;

    public string $buscar = '';
    public string $buscarProducto = '';

    public array $lineas = [];
    public string $medio = 'efectivo';
    public string $entrega = 'presencial';
    public string $docTipo = '';
    public string $docFolio = '';
    public string $totalDeseado = '';
    public string $motivo = '';

    public ?string $bloqueo = null;
    public array $avisos = [];

    public function mount(): void
    {
        abort_unless(Auth::user()?->admin, 403);
        if ($this->pedidoId) {
            $this->cargarPedido($this->pedidoId);
        }
    }

    #[Computed]
    public function resultadosPedidos()
    {
        $q = trim($this->buscar);
        $consulta = DB::table('pedido_encabezados as e')
            ->leftJoin('users as c', 'c.id', '=', 'e.cliente_id')
            ->leftJoin('estados as s', 's.id', '=', 'e.estado_id')
            ->orderByDesc('e.id')->limit(25);
        if ($q !== '') {
            $consulta->where(function ($w) use ($q) {
                if (ctype_digit($q)) {
                    $w->orWhere('e.id', (int) $q);
                }
                $w->orWhere('e.documento_folio', 'like', "%{$q}%")
                    ->orWhereRaw("LOWER(COALESCE(c.name,'') || ' ' || COALESCE(c.lastname,'')) like ?", ['%' . mb_strtolower($q) . '%']);
            });
        }

        return $consulta->get(['e.id', 'e.created_at', 'e.medio_pago', 'e.total', 'e.documento_folio', 's.titulo as estado', 'c.name', 'c.lastname']);
    }

    #[Computed]
    public function productos()
    {
        $q = trim($this->buscarProducto);
        if (mb_strlen($q) < 2) {
            return collect();
        }

        return DB::table('subproductos as sp')->join('productos as p', 'p.id', '=', 'sp.producto_id')
            ->where('sp.activo', true)
            ->where(function ($w) use ($q) {
                $like = '%' . mb_strtolower($q) . '%';
                $w->whereRaw('LOWER(p.titulo) like ?', [$like])->orWhereRaw('LOWER(sp.subtitulo) like ?', [$like])->orWhere('sp.codigo_barra', 'like', "%{$q}%");
            })->orderBy('p.titulo')->limit(12)->get(['sp.id', 'sp.precio', 'sp.subtitulo', 'p.titulo']);
    }

    #[Computed]
    public function calculo(): array
    {
        $td = trim($this->totalDeseado) === '' ? null : (int) preg_replace('/\D/', '', $this->totalDeseado);

        return PedidoEdicionService::calcular($this->lineas, $td);
    }

    #[Computed]
    public function historial()
    {
        return $this->pedidoId ? PedidoEdicionService::historial($this->pedidoId) : collect();
    }

    public function elegir(int $id): void
    {
        $this->cargarPedido($id);
    }

    private function cargarPedido(int $id): void
    {
        try {
            $d = PedidoEdicionService::cargar($id);
        } catch (DomainException $e) {
            $this->pedidoId = null;
            $this->dispatch('alerta', mensaje: $e->getMessage());

            return;
        }
        $this->pedidoId = $id;
        $p = $d['pedido'];
        $this->lineas = $d['lineas'];
        $this->medio = $p->medio_pago ?: 'efectivo';
        $this->entrega = $p->tipo_entrega ?: 'presencial';
        $this->docTipo = (string) ($p->documento_tipo ?? '');
        $this->docFolio = (string) ($p->documento_folio ?? '');
        $this->totalDeseado = '';
        $this->motivo = '';
        $this->bloqueo = $d['bloqueo'];
        $this->avisos = $d['avisos'];
    }

    public function volver(): void
    {
        $this->reset(['pedidoId', 'lineas', 'bloqueo', 'avisos', 'totalDeseado', 'motivo', 'buscarProducto']);
    }

    public function agregarProducto(int $subproductoId): void
    {
        $sp = DB::table('subproductos as sp')->join('productos as p', 'p.id', '=', 'sp.producto_id')
            ->where('sp.id', $subproductoId)->first(['sp.id', 'sp.precio', 'sp.subtitulo', 'p.titulo']);
        if (!$sp) {
            return;
        }
        foreach ($this->lineas as $i => $l) {
            if ((int) $l['subproducto_id'] === $subproductoId) {
                $this->lineas[$i]['cantidad'] = (int) $l['cantidad'] + 1;
                $this->buscarProducto = '';

                return;
            }
        }
        $this->lineas[] = [
            'id' => null, 'subproducto_id' => (int) $sp->id, 'nombre' => ucwords(trim($sp->titulo . ' ' . $sp->subtitulo)),
            'precio' => (int) $sp->precio, 'cantidad' => 1, 'descuento' => 0,
        ];
        $this->buscarProducto = '';
    }

    public function quitar(int $indice): void
    {
        unset($this->lineas[$indice]);
        $this->lineas = array_values($this->lineas);
    }

    public function guardar(): void
    {
        $this->validate([
            'motivo' => 'required|string|min:5|max:255',
            'lineas.*.cantidad' => 'required|integer|min:1|max:100000',
            'lineas.*.precio' => 'required|integer|min:0',
            'lineas.*.descuento' => 'nullable|integer|min:0',
        ], [], ['motivo' => 'motivo']);

        $td = trim($this->totalDeseado) === '' ? null : (int) preg_replace('/\D/', '', $this->totalDeseado);
        try {
            $r = PedidoEdicionService::guardar((int) $this->pedidoId, [
                'lineas' => array_map(fn ($l) => $l + ['descuento' => (int) ($l['descuento'] ?? 0)], $this->lineas),
                'medio' => $this->medio, 'entrega' => $this->entrega, 'total_deseado' => $td, 'motivo' => $this->motivo,
                'doc_tipo' => $this->docTipo, 'doc_folio' => $this->docFolio,
            ], (int) Auth::id());
        } catch (DomainException $e) {
            $this->dispatch('alerta', mensaje: $e->getMessage());

            return;
        }

        $msg = "Pedido N° {$this->pedidoId} modificado. Total: $" . number_format($r['total'], 0, ',', '.');
        if ($r['desconciliada']) {
            $msg .= ' (se deshizo la conciliación con el POS porque el total cambió)';
        }
        $this->cargarPedido((int) $this->pedidoId);
        unset($this->historial);
        $this->dispatch('mensaje', mensaje: $msg);
    }

    public function render()
    {
        return view('livewire.admin.pedido.editar-pedido', ['medios' => PedidoEdicionService::MEDIOS, 'entregas' => PedidoEdicionService::ENTREGAS]);
    }
}
