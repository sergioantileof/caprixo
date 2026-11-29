<div class="admin-sidebar-backdrop" id="adminSidebarBackdrop"></div>
<aside class="admin-sidebar" id="adminSidebar">

    <a href="dashboard.html" class="sidebar-brand text-decoration-none">
        <img src="{{asset('assets/img/logo_caprixo.svg')}}" alt="Logo Caprixo">
        <span>
            <span class="brand-name d-block">Caprixo</span>
            <span class="brand-tag">Panel admin</span>
        </span>
    </a>
    <nav class="admin-nav">
        <span class="nav-section-title">General</span>
        <a class="@if(request()->routeIs('dashboard')) active @endif" href="{{route('dashboard')}}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="9" rx="1.5" />
                <rect x="14" y="3" width="7" height="5" rx="1.5" />
                <rect x="14" y="12" width="7" height="9" rx="1.5" />
                <rect x="3" y="16" width="7" height="5" rx="1.5" />
            </svg>
            Dashboard
        </a>
        <a class="@if(request()->routeIs('categorias.list')) active @endif" href="{{route('categorias.list')}}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
            Categorías
        </a>
        <a class="@if(request()->routeIs('subcategorias.list')) active @endif" href="{{route('subcategorias.list')}}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
            SubCategorías
        </a>
        <a class="@if(request()->routeIs('productos.list')) active @endif" href="{{route('productos.list')}}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
            Productos
        </a>
        <a class="@if(request()->routeIs('subproductos.list')) active @endif" href="{{route('subproductos.list')}}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
            SubProductos
        </a>
        <a class="@if(request()->routeIs('pedidos.list')) active @endif" href="{{route('pedidos.list')}}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 2h6l1 4H8l1-4z" />
                <path d="M4 6h16l-1.4 13.2A2 2 0 0 1 16.6 21H7.4a2 2 0 0 1-2-1.8L4 6z" />
                <line x1="9" y1="10" x2="15" y2="10" />
            </svg>
            Pedidos
        </a>
        <a class="@if(request()->routeIs('pedidos.caja')) active @endif" href="{{route('pedidos.caja')}}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="9" width="20" height="12" rx="2"/>
                <path d="M6 9V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v3"/>
                <line x1="12" y1="13" x2="12" y2="17"/>
                <path d="M10 15h4"/>
            </svg>
            Caja
        </a>
        <a class="@if(request()->routeIs('compras.list')) active @endif" href="{{route('compras.list')}}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="9" width="20" height="12" rx="2"/>
                <path d="M6 9V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v3"/>
                <line x1="12" y1="13" x2="12" y2="17"/>
                <path d="M10 15h4"/>
            </svg>
            Listado Compras
        </a>    
        <a class="@if(request()->routeIs('compras.recepcion')) active @endif" href="{{route('compras.recepcion')}}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="9" width="20" height="12" rx="2"/>
                <path d="M6 9V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v3"/>
                <line x1="12" y1="13" x2="12" y2="17"/>
                <path d="M10 15h4"/>
            </svg>
            Recepción Compras
        </a>
        <a class="@if(request()->routeIs('clientes.list')) active @endif" href="{{route('clientes.list')}}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
            Clientes
        </a>
        <a class="@if(request()->routeIs('materia.prima.list') || request()->routeIs('materia.prima.crear')) active @endif" href="{{route('materia.prima.list')}}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
            </svg>
            Materias Prima
        </a>        
    </nav>
    <div class="sidebar-foot">
        <a href="{{route('home')}}">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                <polyline points="9 22 9 12 15 12 15 22" />
            </svg>
            Volver al Sitio Público
        </a>
        <form method="POST" action="{{route('logout')}}">
            @csrf
            <button type="submit" class="btn-nav-solid">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                    <polyline points="16 17 21 12 16 7" />
                    <line x1="21" y1="12" x2="9" y2="12" />
                </svg>
                Cerrar sesión                
            </button>
        </form>
    </div>
</aside>