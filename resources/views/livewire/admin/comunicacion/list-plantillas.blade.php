<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Comunicaciones / <span>Plantillas</span></p>
            <h1>Plantillas</h1>
            <p>Todo envío usa una plantilla. Email: HTML con <code>@{{nombre}}</code>. WhatsApp: texto aprobado por Meta con <code>@{{1}}</code>, <code>@{{2}}</code>.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn-outline-verde" wire:click="sincronizarMeta" wire:loading.attr="disabled">Sincronizar con Meta</button>
            <button type="button" class="btn-outline-verde" wire:click="nueva('whatsapp')">+ WhatsApp</button>
            <button type="button" class="btn-caprixo" wire:click="nueva('email')">+ Email</button>
        </div>
    </div>
    @include('livewire.admin.comunicacion._menu')

    <div class="admin-panel">
        <div class="admin-toolbar">
            <select class="form-select" style="max-width:170px;" wire:model.live="canal" aria-label="Canal">
                <option value="">Todos los canales</option>
                <option value="email">Email</option>
                <option value="whatsapp">WhatsApp</option>
            </select>
            <span class="small ms-auto" style="color:#849486;"><strong>{{ $plantillas->count() }}</strong> plantillas</span>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Canal</th><th>Nombre</th><th>Código</th><th>Meta</th><th>Tipo</th><th>Estado</th><th style="text-align:right;">Acciones</th></tr></thead>
                <tbody>
                @forelse ($plantillas as $p)
                    <tr wire:key="pl-{{ $p->id }}">
                        <td>{{ $p->canal === 'email' ? 'Email' : 'WhatsApp' }}</td>
                        <td><div class="cell-main">{{ $p->nombre }}</div><div class="cell-sub">{{ \Illuminate\Support\Str::limit(strip_tags($p->asunto ?: $p->contenido), 70) }}</div></td>
                        <td class="cell-sub">{{ $p->codigo }}</td>
                        <td class="cell-sub">
                            @if ($p->canal === 'whatsapp')
                                {{ $p->wsp_nombre }} · {{ $p->wsp_estado }}
                            @else — @endif
                        </td>
                        <td>{{ $p->marketing ? 'Comercial' : 'Transaccional' }}</td>
                        <td><span class="badge-estado {{ $p->activo ? 'badge-activo' : 'badge-inactivo' }}">{{ $p->activo ? 'Activa' : 'Inactiva' }}</span></td>
                        <td>
                            <div class="row-actions justify-content-end">
                                <button type="button" class="icon-btn edit" wire:click="editar({{ $p->id }})" title="Editar" aria-label="Editar {{ $p->nombre }}">✎</button>
                                <button type="button" class="icon-btn {{ $p->activo ? 'delete' : 'edit' }}" wire:click="cambiarEstado({{ $p->id }})"
                                    wire:confirm="¿{{ $p->activo ? 'Desactivar' : 'Activar' }} la plantilla «{{ $p->nombre }}»?" title="{{ $p->activo ? 'Desactivar' : 'Activar' }}">⏻</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4" style="color:#849486;">Aún no hay plantillas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @php $ph = $form->canal === 'email' ? '<p>Hola {' . '{nombre}},</p>' : 'Hola {' . '{1}}, tu pedido está listo.'; @endphp
    <div wire:ignore.self class="modal fade admin-modal" id="modalPlantilla" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">{{ $form->id ? 'Editar' : 'Nueva' }} plantilla de {{ $form->canal === 'email' ? 'email' : 'WhatsApp' }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit="guardar" novalidate>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="pl_codigo">Código *</label>
                                <input id="pl_codigo" class="form-control @error('form.codigo') is-invalid @enderror" wire:model="form.codigo" placeholder="bienvenida">
                                @error('form.codigo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="pl_nombre">Nombre *</label>
                                <input id="pl_nombre" class="form-control @error('form.nombre') is-invalid @enderror" wire:model="form.nombre">
                                @error('form.nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            @if ($form->canal === 'email')
                                <div class="col-12">
                                    <label class="form-label" for="pl_asunto">Asunto *</label>
                                    <input id="pl_asunto" class="form-control @error('form.asunto') is-invalid @enderror" wire:model="form.asunto" placeholder="Hola @{{nombre}}, tenemos novedades">
                                    @error('form.asunto') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            @else
                                <div class="col-md-4">
                                    <label class="form-label" for="pl_wn">Nombre en Meta *</label>
                                    <input id="pl_wn" class="form-control @error('form.wsp_nombre') is-invalid @enderror" wire:model="form.wsp_nombre" placeholder="promo_semana">
                                    @error('form.wsp_nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label" for="pl_wi">Idioma *</label>
                                    <input id="pl_wi" class="form-control" wire:model="form.wsp_idioma">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" for="pl_wc">Categoría</label>
                                    <select id="pl_wc" class="form-select" wire:model="form.wsp_categoria">
                                        <option value="MARKETING">Marketing</option><option value="UTILITY">Utilidad</option><option value="AUTHENTICATION">Autenticación</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" for="pl_we">Estado en Meta</label>
                                    <select id="pl_we" class="form-select" wire:model="form.wsp_estado">
                                        @foreach (['PENDING','APPROVED','REJECTED','PAUSED','DISABLED','IN_APPEAL'] as $e)<option value="{{ $e }}">{{ $e }}</option>@endforeach
                                    </select>
                                </div>
                            @endif

                            <div class="col-12">
                                <label class="form-label" for="pl_cont">{{ $form->canal === 'email' ? 'Contenido HTML *' : 'Texto del cuerpo * (igual al enviado a Meta)' }}</label>
                                <textarea id="pl_cont" rows="{{ $form->canal === 'email' ? 10 : 5 }}" class="form-control @error('form.contenido') is-invalid @enderror" style="font-family:monospace;font-size:.85rem;" wire:model="form.contenido"
                                    placeholder="{{ $ph }}"></textarea>
                                @error('form.contenido') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                @if ($form->canal === 'email')
                                    <div class="form-text">Variables: <code>@{{nombre}}</code> <code>@{{apellido}}</code> <code>@{{nombre_completo}}</code> <code>@{{codigo}}</code> <code>@{{email}}</code> <code>@{{celular}}</code> y <code>@{{link_baja}}</code> (enlace para darse de baja; inclúyelo en comerciales).</div>
                                @endif
                            </div>

                            @if ($form->canal === 'whatsapp')
                                <div class="col-12">
                                    <label class="form-label" for="pl_vars">Variables en orden (@{{1}}, @{{2}}…)</label>
                                    <input id="pl_vars" class="form-control" wire:model="form.variablesTxt" placeholder="nombre, codigo">
                                    <div class="form-text">Nombres separados por coma: el primero rellena <code>@{{1}}</code>, el segundo <code>@{{2}}</code>.</div>
                                </div>
                            @endif

                            <div class="col-12 d-flex flex-wrap gap-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="pl_mkt" wire:model="form.marketing">
                                    <label class="form-check-label" for="pl_mkt">Comercial (solo a clientes con opt-in)</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="pl_act" wire:model="form.activo">
                                    <label class="form-check-label" for="pl_act">Activa</label>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-caprixo px-4" wire:loading.attr="disabled">Guardar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
