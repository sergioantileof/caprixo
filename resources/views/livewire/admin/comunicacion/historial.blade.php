<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Comunicaciones / <span>Historial</span></p>
            <h1>Historial de envíos</h1>
            <p>Cada email o WhatsApp enviado queda asociado al cliente (<code>user_id</code>).</p>
        </div>
        <a class="btn-outline-verde" style="text-decoration:none;" href="{{ route('comunicaciones.exportar', array_filter(['desde' => $desde, 'hasta' => $hasta, 'canal' => $canal])) }}">Exportar a Excel</a>
    </div>
    @include('livewire.admin.comunicacion._menu')

    <div class="admin-panel">
        <div class="admin-toolbar flex-wrap">
            <input type="search" class="form-control" style="max-width:240px;" wire:model.live.debounce.300ms="busqueda" placeholder="Cliente, destino o asunto..." aria-label="Buscar">
            <select class="form-select" style="max-width:140px;" wire:model.live="canal" aria-label="Canal"><option value="">Canal</option><option value="email">Email</option><option value="whatsapp">WhatsApp</option></select>
            <select class="form-select" style="max-width:150px;" wire:model.live="estado" aria-label="Estado"><option value="">Estado</option>@foreach (\App\Services\Comunicaciones\Estados::ETIQUETAS as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select>
            <select class="form-select" style="max-width:140px;" wire:model.live="tipo" aria-label="Tipo"><option value="">Tipo</option><option value="individual">Individual</option><option value="masivo">Masivo</option><option value="chat">Chat</option></select>
            <input type="date" class="form-control" style="max-width:150px;" wire:model.live="desde" aria-label="Desde">
            <input type="date" class="form-control" style="max-width:150px;" wire:model.live="hasta" aria-label="Hasta">
            <button type="button" class="btn-outline-verde" wire:click="limpiar">Borrar filtros</button>
            <span class="small ms-auto text-muted"><strong>{{ $envios->total() }}</strong> envíos</span>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Fecha</th><th>Cliente</th><th>Canal</th><th>Plantilla / asunto</th><th>Destino</th><th>Estado</th><th>Entregado</th><th>Leído</th><th>Detalle</th></tr></thead>
                <tbody>
                @forelse ($envios as $e)
                    <tr wire:key="h-{{ $e->id }}">
                        <td class="cell-sub">{{ $e->created_at?->format('d-m-Y H:i') }}</td>
                        <td>@if ($e->usuario)<div class="cell-main">{{ trim($e->usuario->name . ' ' . $e->usuario->lastname) }}</div><div class="cell-sub">{{ $e->usuario->codigo }}</div>@else — @endif</td>
                        <td>{{ $e->canal === 'email' ? 'Email' : 'WhatsApp' }} <span class="cell-sub">· {{ $e->tipo }}</span></td>
                        <td><div class="cell-main">{{ $e->plantilla?->nombre ?? 'Chat' }}</div><div class="cell-sub">{{ \Illuminate\Support\Str::limit($e->asunto ?: $e->contenido, 60) }}</div></td>
                        <td class="cell-sub">{{ $e->destino }}</td>
                        <td>@include('livewire.admin.comunicacion._estado', ['estado' => $e->estado])</td>
                        <td class="cell-sub">{{ $e->entregado_at?->format('d-m H:i') }}</td>
                        <td class="cell-sub">{{ $e->leido_at?->format('d-m H:i') }}</td>
                        <td class="cell-sub" style="max-width:240px;">{{ $e->error }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center py-4 text-muted">No hay envíos con estos filtros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $envios->links() }}</div>
    </div>
</div>
