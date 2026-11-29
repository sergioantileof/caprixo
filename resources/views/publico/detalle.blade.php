<x-layouts::app :title="__('Detalle Producto')">
  @livewire('producto.detalle', ['slug' => $slug])
</x-layouts::app>