<div wire:poll.4s>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Comunicaciones / <span>Chat WhatsApp</span></p>
            <h1>Chat WhatsApp</h1>
            <p>Conversaciones con clientes. Se actualiza solo cada pocos segundos.</p>
        </div>
    </div>
    @include('livewire.admin.comunicacion._menu')

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="admin-panel p-2" style="height:620px;display:flex;flex-direction:column;">
                <div class="d-flex gap-2 p-2">
                    <input type="search" class="form-control" wire:model.live.debounce.400ms="busqueda" placeholder="Buscar..." aria-label="Buscar conversación">
                    <div class="form-check form-switch align-self-center text-nowrap m-0">
                        <input class="form-check-input" type="checkbox" id="chat_nl" wire:model.live="soloNoLeidos"><label class="form-check-label small" for="chat_nl">No leídos</label>
                    </div>
                </div>
                <div style="overflow-y:auto;flex:1;">
                    @forelse ($this->conversaciones as $c)
                        <button type="button" wire:key="cv-{{ $c->id }}" wire:click="abrir({{ $c->id }})"
                            class="w-100 text-start border-0 px-3 py-2 d-flex justify-content-between align-items-start"
                            style="background:{{ $conversacionId === $c->id ? '#e9f3ec' : 'transparent' }};border-bottom:1px solid #eef2ef !important;">
                            <span>
                                <span class="d-block cell-main">{{ $c->nombreMostrar() }}</span>
                                <span class="d-block cell-sub">{{ \App\Services\Comunicaciones\Telefono::formatear($c->telefono) }}</span>
                            </span>
                            <span class="text-end">
                                <span class="d-block cell-sub">{{ $c->ultimo_mensaje_at?->diffForHumans(short: true) }}</span>
                                @if ($c->no_leidos > 0)<span class="badge rounded-pill" style="background:#25a65b;">{{ $c->no_leidos }}</span>@endif
                            </span>
                        </button>
                    @empty
                        <p class="text-muted p-3 mb-0">Aún no hay conversaciones. Aparecen cuando un cliente escribe o recibe una plantilla.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="admin-panel" style="height:620px;display:flex;flex-direction:column;">
                @if ($this->conversacion)
                    @php $conv = $this->conversacion; $abierta = $conv->ventanaAbierta(); @endphp
                    <div class="px-3 py-2 d-flex justify-content-between align-items-center" style="border-bottom:1px solid #e5ece7;">
                        <div>
                            <div class="cell-main">{{ $conv->nombreMostrar() }}</div>
                            <div class="cell-sub">{{ \App\Services\Comunicaciones\Telefono::formatear($conv->telefono) }}@if (!$conv->usuario) · número sin cliente asociado @endif</div>
                        </div>
                        @if ($conv->usuario)
                            <a class="btn-outline-verde px-2 py-1" style="text-decoration:none;font-size:.85rem;" href="{{ route('comunicaciones.historial', ['cliente' => $conv->user_id]) }}">Ver historial</a>
                        @endif
                    </div>

                    @php $ultimoId = $this->mensajes->last()?->id ?? 0; @endphp
                    <div wire:key="msgs-{{ $conv->id }}-{{ $ultimoId }}" x-data x-init="$nextTick(() => $el.scrollTop = $el.scrollHeight)"
                         style="flex:1;overflow-y:auto;padding:14px;background:#f1f5f2;">
                        @foreach ($this->mensajes as $m)
                            @php $sal = $m->direccion === 'saliente'; @endphp
                            <div wire:key="m-{{ $m->id }}" class="d-flex mb-2 {{ $sal ? 'justify-content-end' : '' }}">
                                <div style="max-width:78%;padding:8px 12px;border-radius:12px;background:{{ $sal ? '#d9f2d4' : '#fff' }};box-shadow:0 1px 1px rgba(0,0,0,.08);">
                                    @if ($m->media_id && $m->direccion === 'entrante')
                                        @if ($m->tipo === 'image' || $m->tipo === 'sticker')
                                            <a href="{{ route('comunicaciones.media', $m) }}" target="_blank" rel="noopener"><img src="{{ route('comunicaciones.media', $m) }}" alt="Imagen recibida" style="max-width:220px;border-radius:8px;" loading="lazy"></a>
                                        @elseif ($m->tipo === 'audio')
                                            <audio controls preload="none" src="{{ route('comunicaciones.media', $m) }}" style="max-width:240px;"></audio>
                                        @elseif ($m->tipo === 'video')
                                            <video controls preload="none" src="{{ route('comunicaciones.media', $m) }}" style="max-width:240px;"></video>
                                        @else
                                            <a href="{{ route('comunicaciones.media', $m) }}" target="_blank" rel="noopener">📎 Abrir archivo</a>
                                        @endif
                                    @endif
                                    @if ($m->contenido)<div style="white-space:pre-wrap;word-break:break-word;">{{ $m->contenido }}</div>@endif
                                    <div class="text-end" style="font-size:.7rem;color:#6b7a70;">
                                        {{ ($m->enviado_at ?? $m->created_at)?->format('d-m H:i') }}
                                        @if ($sal)
                                            · {{ ['enviado' => '✓', 'entregado' => '✓✓', 'leido' => '✓✓ leído', 'fallido' => 'falló', 'en_cola' => '…'][$m->estado] ?? $m->estado }}
                                        @endif
                                    </div>
                                    @if ($m->estado === 'fallido' && $m->error)<div style="font-size:.72rem;color:#9b2c2c;">{{ $m->error }}</div>@endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="p-2" style="border-top:1px solid #e5ece7;">
                        @if ($abierta)
                            <form wire:submit="enviar" class="d-flex gap-2">
                                <textarea class="form-control @error('texto') is-invalid @enderror" rows="2" wire:model="texto" placeholder="Escribe un mensaje..." aria-label="Mensaje"></textarea>
                                <button type="submit" class="btn-caprixo px-4" wire:loading.attr="disabled">Enviar</button>
                            </form>
                            @error('texto')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                        @else
                            <div class="small text-muted mb-2">Pasaron más de 24 h desde el último mensaje del cliente: WhatsApp solo permite reabrir la conversación con una plantilla aprobada.</div>
                            <div class="d-flex gap-2">
                                <select class="form-select" wire:model="plantillaId" aria-label="Plantilla">
                                    <option value="">Elige una plantilla…</option>
                                    @foreach ($this->plantillas as $pl)<option value="{{ $pl->id }}">{{ $pl->nombre }}</option>@endforeach
                                </select>
                                <button type="button" class="btn-caprixo px-4" wire:click="enviarPlantilla" wire:loading.attr="disabled">Enviar</button>
                            </div>
                            @error('plantillaId')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                        @endif
                    </div>
                @else
                    <div class="d-flex align-items-center justify-content-center text-muted h-100">Elige una conversación de la lista.</div>
                @endif
            </div>
        </div>
    </div>
</div>
