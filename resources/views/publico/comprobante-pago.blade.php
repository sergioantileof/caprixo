<x-layouts::app :title="__('Comprobante de Pago')">
    @livewire('compra.comprobante-pago', ['pedidoId' => $pedidoId, 'pagoId' => $pagoId])
</x-layouts::app>