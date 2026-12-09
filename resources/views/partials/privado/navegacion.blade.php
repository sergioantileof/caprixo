<div class="admin-sidebar-backdrop" id="adminSidebarBackdrop"></div>
<aside class="admin-sidebar" id="adminSidebar">

    <a href="{{ route('dashboard') }}" class="sidebar-brand text-decoration-none">
        <img src="{{asset('assets/img/logo_caprixo.svg')}}" alt="Logo Caprixo">
        <span>
            <span class="brand-name d-block">Caprixo</span>
            <span class="brand-tag">Panel admin</span>
        </span>
    </a>
    @php
        // Iconos (contenido del <svg>) reutilizados por varios enlaces
        $ico = [
            'panel'   => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
            'cubo'    => '<path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>',
            'barras'  => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
            'pedido'  => '<path d="M9 2h6l1 4H8l1-4z"/><path d="M4 6h16l-1.4 13.2A2 2 0 0 1 16.6 21H7.4a2 2 0 0 1-2-1.8L4 6z"/><line x1="9" y1="10" x2="15" y2="10"/>',
            'caja'    => '<rect x="2" y="9" width="20" height="12" rx="2"/><path d="M6 9V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v3"/><line x1="12" y1="13" x2="12" y2="17"/><path d="M10 15h4"/>',
            'tabla'   => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/>',
            'factura' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="9" y1="13" x2="15" y2="13"/><line x1="9" y1="17" x2="13" y2="17"/>',
            'personas'=> '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'camion'  => '<rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
            'libro'   => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/><line x1="9" y1="7" x2="16" y2="7"/><line x1="9" y1="11" x2="16" y2="11"/>',
            'stock'   => '<path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5"/><line x1="12" y1="13" x2="12" y2="21"/>',
            'chat'    => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
            'lineas'  => '<polyline points="3 17 9 11 13 15 21 7"/><polyline points="15 7 21 7 21 13"/>',
        ];

        // Menú agrupado por módulo: [título, [[etiqueta, ruta, patrones de ruta activa, icono], ...]]
        $menu = [
            ['General', [
                ['Dashboard', 'dashboard', ['dashboard'], 'panel'],
            ]],
            ['Catálogo', [
                ['Categorías', 'categorias.list', ['categorias.*'], 'cubo'],
                ['SubCategorías', 'subcategorias.list', ['subcategorias.*'], 'cubo'],
                ['Productos', 'productos.list', ['productos.*'], 'cubo'],
                ['SubProductos', 'subproductos.list', ['subproductos.*'], 'cubo'],
            ]],
            ['Ventas', [
                ['Pedidos', 'pedidos.list', ['pedidos.list'], 'pedido'],
                ['Caja', 'pedidos.caja', ['pedidos.caja'], 'caja'],
                ['Control de cajas', 'caja.listado', ['caja.*'], 'tabla'],
                ['Ventas POS (Haulmer)', 'haulmer.ventas', ['haulmer.*'], 'caja'],
                ['Reporte de ventas', 'reportes.ventas', ['reportes.ventas'], 'barras'],
                ['Ventas por proveedor', 'reportes.subproductos', ['reportes.subproductos'], 'barras'],
                ['Análisis de ventas (IA)', 'analisis.ventas', ['analisis.ventas*'], 'lineas'],
                ['Clientes', 'clientes.list', ['clientes.*'], 'personas'],
                ['Modificar pedido', 'pedidos.editar', ['pedidos.editar'], 'pedido'],
            ]],
            ['Compras', [
                ['Estadísticas de compras', 'compras.estadisticas', ['compras.estadisticas'], 'lineas'],
                ['Listado de compras', 'compras.list', ['compras.list'], 'caja'],
                ['Recepción de compras', 'compras.recepcion', ['compras.recepcion'], 'caja'],
                ['Facturas proveedor', 'compras.facturas', ['compras.facturas*'], 'factura'],
                ['Proveedores', 'proveedores.list', ['proveedores.*'], 'camion'],
            ]],
            ['Inventario', [
                ['Materias primas', 'materia.prima.list', ['materia.prima.*'], 'cubo'],
                ['Recetas', 'recetas.list', ['recetas.*'], 'libro'],
                ['Stock', 'stock.panel', ['stock.*'], 'stock'],
            ]],
            ['Comunicación', [
                ['Comunicaciones', 'comunicaciones.panel', ['comunicaciones.*'], 'chat'],
            ]],
        ];
    @endphp
    <nav class="admin-nav">
        @foreach($menu as [$titulo, $enlaces])
            <span class="nav-section-title">{{ $titulo }}</span>
            @foreach($enlaces as [$etiqueta, $ruta, $activa, $icono])
                <a class="@if(request()->routeIs(...$activa)) active @endif" href="{{ route($ruta) }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $ico[$icono] !!}</svg>
                    {{ $etiqueta }}
                </a>
            @endforeach
        @endforeach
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