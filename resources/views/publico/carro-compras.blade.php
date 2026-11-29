<x-layouts::app :title="__('Home')">
  @include('partials.publico.paginas.carro-compras-banner')

  @livewire('compra.detalle-carro')

  @include('partials.publico.paginas.carro-compras-interes')
</x-layouts::app>