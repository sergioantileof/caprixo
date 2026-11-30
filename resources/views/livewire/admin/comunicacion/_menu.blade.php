<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach ([
        'comunicaciones.panel' => 'Panel',
        'comunicaciones.enviar' => 'Envío individual',
        'comunicaciones.campanas' => 'Campañas',
        'comunicaciones.chat' => 'Chat WhatsApp',
        'comunicaciones.plantillas' => 'Plantillas',
        'comunicaciones.historial' => 'Historial',
        'comunicaciones.consentimientos' => 'Consentimientos',
    ] as $ruta => $texto)
        <a href="{{ route($ruta) }}" class="{{ request()->routeIs($ruta . '*') ? 'btn-caprixo' : 'btn-outline-verde' }} px-3 py-1" style="text-decoration:none;font-size:.9rem;">{{ $texto }}</a>
    @endforeach
</div>
