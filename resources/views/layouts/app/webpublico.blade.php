<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.publico.compartidos.head')
    @livewireStyles
</head>

<body>
    @include('partials.publico.compartidos.top-barra')

    @include('partials.publico.compartidos.top-navegacion')

    <main>
        {{ $slot }}
    </main>

    <!-- =============== OFFCANVAS: CARRO DE COMPRAS =============== -->
    @livewire('compra.agregar-carro')

    <!-- =============== MODAL: CONFIRMACIÓN DE PAGO (simulado) =============== -->
    @include('partials.publico.compartidos.footer-modal-confirmar')

    <!-- =============== FOOTER =============== -->
    @include('partials.publico.compartidos.footer')

    @livewireScripts
    @include('partials.publico.compartidos.footer-javascript')
    @stack('js')
    
</body>

</html>
