<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach ([
        'stock.panel'         => 'Panel',
        'stock.inventario'    => 'Inventario',
        'stock.movimientos'   => 'Movimientos',
        'stock.conteo'        => 'Conteo físico',
        'stock.configuracion' => 'Configuración',
    ] as $ruta => $etiqueta)
        <a href="{{ route($ruta) }}" class="{{ request()->routeIs($ruta) ? 'btn-caprixo' : 'btn-outline-verde' }} px-3 text-decoration-none">{{ $etiqueta }}</a>
    @endforeach
    <a href="{{ route('materia.prima.list') }}" class="btn-outline-verde px-3 text-decoration-none ms-auto">Materias primas</a>
</div>
