<header style="position: sticky; top: 0;  z-index: 1000;">
    <nav class="navbar navbar-expand-lg navbar-caprixo" aria-label="Navegación principal">
        <div class="container-xl">
            <a class="navbar-brand brand-mark" href="{{route('home')}}">
                <img src="{{asset('assets/img/logo_caprixo.svg')}}" alt="Caprixo">
                <span class="brand-text">
                    <span class="brand-name">Caprixo</span>
                    <span class="brand-tag">Empanadas &amp; Panadería</span>
                </span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navCaprixo" aria-controls="navCaprixo" aria-expanded="false" aria-label="Abrir menú" style="border-color: rgba(250,245,228,0.4);">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navCaprixo">
                <ul class="navbar-nav mx-lg-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link @if(request()->routeIs('home')) active @endif" href="{{route('home')}}" wire:navigate>
                            Inicio
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @if(request()->routeIs('productos')) active @endif" href="{{route('productos')}}" wire:navigate>
                            Productos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @if(request()->routeIs('quienes.somos')) active @endif" href="{{route('quienes.somos')}}" wire:navigate>
                            Quiénes Somos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @if(request()->routeIs('contacto')) active @endif" href="{{route('contacto')}}" wire:navigate>
                            Contáctenos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @if(request()->routeIs('politicas')) active @endif" href="{{route('politicas')}}" wire:navigate>
                            Políticas
                        </a>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @if(!Auth::check())
                        <a href="{{route('login')}}" wire:navigate class="btn-nav-outline">
                            Iniciar sesión
                        </a>
                        <a href="{{route('registro')}}" wire:navigate class="btn-nav-solid">
                            Regístrese
                        </a>
                    @else
                        
                        @if(Auth::user()->admin === true)
                            <a class="btn-nav-solid" href="{{route('dashboard')}}">Admin</a>
                        @endif
                        
                        <a class="btn-nav-solid" href="{{route('micuenta')}}" wire:navigate>Mi Cuenta</a>
                        <form method="POST" action="{{route('logout')}}">
                            @csrf
                            <button type="submit" class="btn-nav-solid">Salir</button>
                        </form>
                    @endif
                    
                    @livewire('compra.contar-carro')
                </div>
            </div>
        </div>
    </nav>
</header>