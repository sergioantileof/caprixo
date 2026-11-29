<x-layouts::app :title="__('Productos Caprixo')">
  @include('partials.publico.paginas.producto-elige-agregar')
  
  @livewire('producto.listado')

  @include('partials.publico.paginas.producto-confianza')
</x-layouts::app>