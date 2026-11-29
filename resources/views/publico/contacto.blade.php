<x-layouts::app :title="__('Home')">
  @include('partials.publico.paginas.contactenos-banner')
  @livewire('contacto.form-contacto')
</x-layouts::app>