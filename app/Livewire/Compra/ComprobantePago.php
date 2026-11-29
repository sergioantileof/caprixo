<?php

namespace App\Livewire\Compra;

use App\Models\Pago;
use App\Models\PedidoEncabezado;
use Livewire\Component;

class ComprobantePago extends Component
{
    public int $pedidoId;
    public int $pagoId;

    public object $pedido;
    public object $pago;    

    public function mount(int $pedidoId, int $pagoId)
    {
        $this->pedidoId = $pedidoId;
        $this->pagoId = $pagoId;
    }

    public function boot()
    {
        $this->pedido = PedidoEncabezado::with(['estado', 'user', 'user.direcciones', 'pedidoProductos'])->where("id", "=", $this->pedidoId)->first();
        $this->pago = Pago::with(['estado', 'user'])->where("id", "=", $this->pagoId)->first();
    }

    public function render()
    {
        return view('livewire.compra.comprobante-pago');
    }
}
