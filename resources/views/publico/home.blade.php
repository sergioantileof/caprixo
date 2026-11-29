<x-layouts::app :title="__('Home')">
  @include('partials.publico.compartidos.top-banner')  
  @include('partials.publico.paginas.categorias')
  @include('partials.publico.paginas.favoritos')
  @include('partials.publico.paginas.como-trabajamos')
  @include('partials.publico.paginas.haz-tu-pedido')
</x-layouts::app>