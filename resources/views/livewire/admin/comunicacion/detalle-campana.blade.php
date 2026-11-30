<div @if ($c->estado === 'procesando' || $r->p > 0) wire:poll.10s @endif>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Comunicaciones / <a href="{{ route('comunicaciones.campanas') }}">Campañas</a> / <span>{{ $c->nombre }}</span></p>
            <h1>{{ $c->nombre }}</h1>
            <p>{{ $c->canal === 'email' ? 'Email' : 'WhatsApp' }} · Plantilla «{{ $c->plantilla?->nombre }}» · {{ ['procesando' => 'Procesando', 'lanzada' => 'Lanzada', 'cancelada' => 'Cancelada'][$c->estado] ?? $c->estado }}</p>
        </div>
        @if ($r->p > 0)
            <button type="button" class="btn-outline-verde" wire:click="cancelarPendientes" wire:confirm="¿Cancelar los {{ $r->p }} envíos que aún no salen?">Cancelar {{ $r->p }} pendientes</button>
        @endif
    </div>
    @include('livewire.admin.comunicacion._menu')

    <div class="row g-3 mb-3">
        @foreach ([['Registrados', $r->t], ['Pendientes', $r->p], ['Enviados', $r->e], ['Entregados', $r->d], ['Leídos', $r->l], ['Fallidos', $r->f], ['Cancelados', $r->c]] as [$t, $v])
            <div class="col-6 col-md-3 col-lg"><div class="admin-panel p-3"><div class="small text-muted">{{ $t }}</div><div style="font-size:1.6rem;font-weight:700;">{{ number_format($v, 0, ',', '.') }}</div></div></div>
        @endforeach
    </div>

    <div class="admin-panel">
        <div class="admin-toolbar">
            <select class="form-select" style="max-width:190px;" wire:model.live="estado" aria-label="Estado">
                <option value="">Todos los estados</option>
                @foreach (\App\Services\Comunicaciones\Estados::ETIQUETAS as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach
            </select>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Cliente</th><th>Destino</th><th>Estado</th><th>Enviado</th><th>Entregado</th><th>Leído</th><th>Detalle</th></tr></thead>
                <tbody>
                @foreach ($envios as $e)
                    <tr wire:key="e-{{ $e->id }}">
                        <td>{{ trim(($e->usuario?->name ?? '') . ' ' . ($e->usuario?->lastname ?? '')) ?: '—' }}</td>
                        <td class="cell-sub">{{ $e->destino }}</td>
                        <td>@include('livewire.admin.comunicacion._estado', ['estado' => $e->estado])</td>
                        <td class="cell-sub">{{ $e->enviado_at?->format('d-m H:i') }}</td>
                        <td class="cell-sub">{{ $e->entregado_at?->format('d-m H:i') }}</td>
                        <td class="cell-sub">{{ $e->leido_at?->format('d-m H:i') }}</td>
                        <td class="cell-sub" style="max-width:260px;">{{ $e->error }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $envios->links() }}</div>
    </div>
</div>
