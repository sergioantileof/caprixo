<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Comunicaciones / <span>Campañas</span></p>
            <h1>Campañas masivas</h1>
            <p>Envía una plantilla a un grupo de clientes. Solo reciben quienes tienen permiso (opt-in) y no se han dado de baja.</p>
        </div>
        <button type="button" class="btn-caprixo" wire:click="nueva">+ Nueva campaña</button>
    </div>
    @include('livewire.admin.comunicacion._menu')

    <div class="admin-panel">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Campaña</th><th>Canal</th><th>Plantilla</th><th>Estado</th><th>Registrados</th><th>Enviados</th><th>Entregados</th><th>Leídos</th><th>Fecha</th><th></th></tr></thead>
                <tbody>
                @forelse ($campanas as $c)
                    <tr wire:key="c-{{ $c->id }}">
                        <td><div class="cell-main">{{ $c->nombre }}</div></td>
                        <td>{{ $c->canal === 'email' ? 'Email' : 'WhatsApp' }}</td>
                        <td class="cell-sub">{{ $c->plantilla?->nombre }}</td>
                        <td>{{ ['procesando' => 'Procesando', 'lanzada' => 'Lanzada', 'cancelada' => 'Cancelada'][$c->estado] ?? $c->estado }}</td>
                        <td>{{ $c->total }}</td><td>{{ $c->n_enviados }}</td><td>{{ $c->n_entregados }}</td><td>{{ $c->n_leidos }}</td>
                        <td class="cell-sub">{{ $c->created_at?->format('d-m-Y H:i') }}</td>
                        <td><a href="{{ route('comunicaciones.campanas.detalle', $c->id) }}" class="btn-outline-verde px-2 py-1" style="text-decoration:none;">Ver</a></td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center py-4 text-muted">Aún no hay campañas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $campanas->links() }}</div>
    </div>

    <div wire:ignore.self class="modal fade admin-modal" id="modalCampana" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">Nueva campaña</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit="lanzar" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="cp_nombre">Nombre *</label>
                                <input id="cp_nombre" class="form-control @error('nombre') is-invalid @enderror" wire:model="nombre" placeholder="Promo de diciembre">
                                @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="cp_canal">Canal</label>
                                <select id="cp_canal" class="form-select" wire:model.live="canal"><option value="email">Email</option><option value="whatsapp">WhatsApp</option></select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="cp_pl">Plantilla *</label>
                                <select id="cp_pl" class="form-select @error('plantillaId') is-invalid @enderror" wire:model.live="plantillaId">
                                    <option value="">Elige…</option>
                                    @foreach ($this->plantillas as $pl)<option value="{{ $pl->id }}">{{ $pl->nombre }}</option>@endforeach
                                </select>
                                @error('plantillaId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            @foreach ($this->variablesExtra as $v)
                                <div class="col-md-4" wire:key="cex-{{ $v }}">
                                    <label class="form-label" for="cex_{{ $v }}">{{ $v }} (igual para todos)</label>
                                    <input id="cex_{{ $v }}" class="form-control" wire:model="extra.{{ $v }}">
                                </div>
                            @endforeach

                            <div class="col-12"><hr class="my-1"><h3 class="h6 mb-0">Audiencia</h3></div>
                            <div class="col-md-4">
                                <label class="form-label" for="cp_ped">Compras</label>
                                <select id="cp_ped" class="form-select" wire:model.live="filtros.pedido">
                                    <option value="">Todos</option><option value="con">Han comprado alguna vez</option><option value="sin">Nunca han comprado</option>
                                    <option value="reciente">Compraron en los últimos N días</option><option value="inactivo">Compraron antes, pero no en los últimos N días</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="cp_dias">N días</label>
                                <input id="cp_dias" type="number" min="1" class="form-control" wire:model.live.debounce.400ms="filtros.dias">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="cp_mes">Cumpleaños en</label>
                                <select id="cp_mes" class="form-select" wire:model.live="filtros.cumple_mes">
                                    <option value="">Cualquier mes</option>
                                    @foreach (['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'] as $i => $m)<option value="{{ $i + 1 }}">{{ $m }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="cp_bus">Nombre/email contiene</label>
                                <input id="cp_bus" class="form-control" wire:model.live.debounce.400ms="filtros.busqueda">
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="cp_act" wire:model.live="filtros.solo_activos">
                                    <label class="form-check-label" for="cp_act">Solo clientes activos</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="alert alert-success py-2 mb-0">
                                    Recibirían el mensaje <strong>{{ number_format($this->destinatarios, 0, ',', '.') }}</strong> clientes
                                    (con {{ $canal === 'email' ? 'email válido' : 'celular' }} {{ ($this->plantilla?->marketing ?? true) ? 'y opt-in vigente' : 'y sin baja' }}).
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input @error('confirmo') is-invalid @enderror" type="checkbox" id="cp_ok" wire:model="confirmo">
                                    <label class="form-check-label" for="cp_ok">Revisé la plantilla y la audiencia; entiendo que el envío no se puede deshacer.</label>
                                    @error('confirmo') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-caprixo px-4" wire:loading.attr="disabled">Lanzar campaña</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
