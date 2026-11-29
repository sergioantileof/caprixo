<x-layouts::app :title="__('Mi Cuenta')">
    @livewire('general.section-top-banner-min', ['titulo' => 'Mi Cuenta', 'origen' => 'Home', 'route' => 'home'])
    @livewire('privado.mi-cuenta')
</x-layouts::app>