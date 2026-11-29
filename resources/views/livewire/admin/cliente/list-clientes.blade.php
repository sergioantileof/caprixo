<div>

    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / <span>Clientes</span></p>
            <h1>Clientes</h1>
            <p>Administra los datos de contacto de los clientes de Caprixo.</p>
        </div>
        <button type="button" class="btn-caprixo" data-bs-toggle="modal" data-bs-target="#modalCliente"
            id="btnNuevoCliente">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                stroke-linecap="round" style="vertical-align:-3px;margin-right:4px;">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            Agregar cliente
        </button>
    </div>

    <div class="admin-panel">
        <div class="admin-toolbar">
            <div class="admin-toolbar-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="search" class="form-control" wire:model.live="busqueda" placeholder="Buscar por nombre, apellido...">
            </div>
            <span class="small ms-auto" style="color:#849486;">
                <span id="contadorClientes">
                    <strong>{{$totalUsers}}</strong>
                </span> clientes
            </span>
        </div>

        @if($totalUsers > 0)
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Contacto</th>
                            <th>Comuna</th>
                            <th>Pedidos</th>
                            <th>Registrado</th>
                            <th style="text-align:right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                            <tr>
                                <td>
                                    <div class="cell-prod">
                                        <span class="admin-profile-mini" style="width:38px;height:38px;border-radius:50%;background:var(--verde);color:var(--crema);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;flex:none;">
                                            {{$user->initials()}}
                                        </span>
                                        <div>
                                            <div class="cell-main">
                                                {{ucwords($user->name)}} {{ucwords($user->lastname)}}
                                            </div>
                                            <div class="cell-sub">
                                                {{$user->email}}
                                            </div>
                                            <div class="cell-sub">
                                                {{$user->id}}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    {{$user->celular}}
                                </td>
                                <td>
                                    {{$user->activo}}
                                </td>
                                <td>
                                    {{$user->pedidos->count()}}
                                </td>
                                <td class="cell-sub">
                                    {{$user->created_at->format('d-m-Y')}}
                                </td>
                                <td>
                                    <div class="row-actions justify-content-end">
                                        <button type="button" class="icon-btn edit" wire:click="editarCliente({{$user->id}})">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                                <path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z" />
                                            </svg>
                                        </button>
                                        {{-- <button type="button" class="icon-btn delete" data-eliminar="${c.id}" data-nombre="${c.nombre} ${c.apellido}" aria-label="Eliminar ${c.nombre}">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 6h18" />
                                                <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                                            </svg>
                                        </button> --}}
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif($totalUsers === 0)
            <div id="clientesVacio" class="text-center py-5">
                <p class="fw-bold mb-1" style="color:var(--verde-oscuro);">No se encontraron clientes</p>
                <p class="small mb-0" style="color:#849486;">Prueba con otro término de búsqueda.</p>
            </div>
        @endif
    </div>

    <!-- =============== MODAL: AGREGAR / EDITAR CLIENTE =============== -->
    <div wire:ignore.self class="modal fade admin-modal" id="modalCliente" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalClienteTitulo">Agregar cliente</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit.prevent="@if($accion === 'crear') crearCliente @else actualizarCliente @endif" class="needs-validation">
                        <input type="hidden" id="cliId">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="nombre">Nombre *</label>
                                <input type="text" class="form-control" wire:model="nombre">
                                @error('nombre')
                                    <span class="text-danger">{{$message}}</span>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="apellido">Apellido *</label>
                                <input type="text" class="form-control" wire:model="apellido">
                                @error('apellido')
                                    <span class="text-danger">{{$message}}</span>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="email">Correo electrónico *</label>
                                <input type="email" class="form-control" wire:model="email">
                                @error('email')
                                    <span class="text-danger">{{$message}}</span>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="celular">Teléfono *</label>
                                <input type="tel" class="form-control" wire:model="celular" placeholder="9....">
                                @error('celular')
                                    <span class="text-danger">{{$message}}</span>
                                @enderror
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="cliDireccion">Dirección</label>
                                <input type="text" class="form-control" id="cliDireccion">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="cliComuna">Comuna</label>
                                <select class="form-select" id="cliComuna">
                                    <option value="" selected>Selecciona</option>
                                    <option>Quilicura</option>
                                    <option>Conchalí</option>
                                    <option>Huechuraba</option>
                                    <option>Renca</option>
                                    <option>Independencia</option>
                                    <option>Recoleta</option>
                                    <option>Pudahuel</option>
                                    <option>Otra</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" class="btn-outline-verde px-4"
                                data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-caprixo px-4">
                                @if($accion === 'crear') Guardar cliente @else Actualizar cliente @endif
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
