<x-layouts::app :title="__('Verificar correo electrónico')">
  @livewire('registro.formulario-verificacion', ['codigo' => $codigo])
</x-layouts::app>