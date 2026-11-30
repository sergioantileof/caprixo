<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Comunicaciones / <span>Envío individual</span></p>
            <h1>Envío individual</h1>
            <p>Envía un email o una plantilla de WhatsApp a un cliente. Queda registrado en su historial.</p>
        </div>
    </div>
    @include('livewire.admin.comunicacion._menu')

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="admin-panel p-3">
                <h2 class="h6 mb-3">1. Cliente</h2>
                @if ($this->cliente)
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="cell-main">{{ trim($this->cliente->name . ' ' . $this->cliente->lastname) }}</div>
                            <div class="cell-sub">{{ $this->cliente->email }} · {{ $this->cliente->celular ?: 'sin celular' }}</div>
                        </div>
                        <button type="button" class="btn-outline-verde px-2 py-1" wire:click="cambiarCliente">Cambiar</button>
                    </div>
                @else
                    <input type="search" class="form-control" wire:model.live.debounce.300ms="busqueda" placeholder="Nombre, email, celular o código..." aria-label="Buscar cliente">
                    <div class="list-group mt-2">
                        @foreach ($this->resultados as $r)
                            <button type="button" class="list-group-item list-group-item-action" wire:key="r-{{ $r->id }}" wire:click="elegir({{ $r->id }})">
                                <strong>{{ trim($r->name . ' ' . $r->lastname) }}</strong>
                                <span class="d-block small text-muted">{{ $r->email }} · {{ $r->celular }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif

                <h2 class="h6 mt-4 mb-3">2. Canal y plantilla</h2>
                <select class="form-select mb-2" wire:model.live="canal" aria-label="Canal">
                    <option value="email">Email (Brevo)</option>
                    <option value="whatsapp">WhatsApp</option>
                </select>
                <select class="form-select" wire:model.live="plantillaId" aria-label="Plantilla">
                    <option value="">Elige una plantilla…</option>
                    @foreach ($this->plantillas as $pl)<option value="{{ $pl->id }}">{{ $pl->nombre }}{{ $pl->marketing ? '' : ' (transaccional)' }}</option>@endforeach
                </select>
                @if ($canal === 'whatsapp' && $this->plantillas->isEmpty())
                    <div class="form-text">No hay plantillas de WhatsApp aprobadas. Créalas en Meta y usa «Sincronizar con Meta» en Plantillas.</div>
                @endif

                @foreach ($this->variablesExtra as $v)
                    <div class="mt-2" wire:key="ex-{{ $v }}">
                        <label class="form-label" for="ex_{{ $v }}">{{ $v }}</label>
                        <input id="ex_{{ $v }}" class="form-control" wire:model.live.debounce.400ms="extra.{{ $v }}">
                    </div>
                @endforeach
            </div>
        </div>

        <div class="col-lg-7">
            <div class="admin-panel p-3">
                <h2 class="h6 mb-3">3. Vista previa</h2>
                @if ($this->cliente && $this->plantilla)
                    @php $v = $this->vista; @endphp
                    <p class="small mb-2">Para: <strong>{{ $v['destino'] ?? '—' }}</strong>@if ($v['asunto']) · Asunto: <strong>{{ $v['asunto'] }}</strong>@endif</p>
                    @if ($v['bloqueo'])
                        <div class="alert alert-warning py-2 small">No se puede enviar: {{ $v['bloqueo'] }}.</div>
                    @endif
                    @if ($canal === 'email')
                        <iframe sandbox title="Vista previa del email" srcdoc="{{ $v['cuerpo'] }}" style="width:100%;height:340px;border:1px solid #dfe6e0;border-radius:8px;background:#fff;"></iframe>
                    @else
                        <div style="background:#e7f6e1;border-radius:10px;padding:12px 14px;white-space:pre-wrap;">{{ $v['cuerpo'] }}</div>
                    @endif
                    <div class="d-flex justify-content-end mt-3">
                        <button type="button" class="btn-caprixo px-4" wire:click="enviar" wire:loading.attr="disabled" @disabled($v['bloqueo'])
                            wire:confirm="¿Enviar este mensaje a {{ $v['destino'] }}?">Enviar</button>
                    </div>
                @else
                    <p class="text-muted mb-0">Elige un cliente y una plantilla para ver el mensaje.</p>
                @endif
            </div>
        </div>
    </div>
</div>
