<div>
    <section class="section-tight">
        <div class="container-xl">
            <div class="row g-4">

                <!-- =============== SIDEBAR DE CUENTA =============== -->
                <div class="col-lg-3">
                    <div class="account-sidebar">
                        <div class="account-avatar" id="accAvatar">{{$user->initials()}}</div>
                        <div class="text-center">
                            <p class="fw-bold mb-0" style="color:var(--verde-oscuro);">
                                {{ucwords($user->name)}} {{ucwords($user->lastname)}}
                            </p>
                            <p class="small mb-0" style="color:#849486;">
                                {{strtolower($user->email)}}
                            </p>
                        </div>

                        <div class="account-points-teaser">
                            <div class="num" id="accPuntosTeaser">{{$avance}}</div>
                            <div class="lbl">Puntos Caprixo</div>
                            <p>&nbsp;</p>
                            <p class="small mb-0" style="color:#849486;">
                                Tienes {{$pedidosTotales}} pedidos, te faltan {{$restantes}} para cobrar tu premio.
                            </p>
                        </div>

                        <nav class="account-nav" aria-label="Secciones de mi cuenta">
                            <button type="button" class="@if($tag === 'perfil') active @endif" wire:click="seleccionaTag('perfil')">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                    <circle cx="12" cy="7" r="4" />
                                </svg>
                                Mi Perfil
                            </button>
                            <button type="button" class="@if($tag === 'compras') active @endif" wire:click="seleccionaTag('compras')">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 2h6l1 4H8l1-4z" />
                                    <path d="M4 6h16l-1.4 13.2A2 2 0 0 1 16.6 21H7.4a2 2 0 0 1-2-1.8L4 6z" />
                                </svg>
                                Mis Compras
                            </button>
                            <button type="button" class="@if($tag === 'direcciones') active @endif" wire:click="seleccionaTag('direcciones')">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                    <circle cx="12" cy="10" r="3" />
                                </svg>
                                Mis Direcciones
                            </button>
                            <button type="button" class="@if($tag === 'ofertas') active @endif" wire:click="seleccionaTag('ofertas')">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M20.59 13.41 11 3.83A2 2 0 0 0 9.59 3.24L3 3v6.59a2 2 0 0 0 .59 1.41l9.58 9.58a2 2 0 0 0 2.82 0l4.6-4.6a2 2 0 0 0 0-2.82z" />
                                    <circle cx="7.5" cy="7.5" r="1.5" />
                                </svg>
                                Mis Promociones
                            </button>
                            <hr>
                            <a href="home.html" class="logout-link">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                    <polyline points="16 17 21 12 16 7" />
                                    <line x1="21" y1="12" x2="9" y2="12" />
                                </svg>
                                Cerrar Sesión
                            </a>
                        </nav>
                    </div>
                </div>

                <!-- =============== CONTENIDO =============== -->
                <div class="col-lg-9">

                    <!-- ---------- MI PERFIL ---------- -->
                    <div class="account-panel @if($tag === 'perfil') active @endif" id="panel-perfil">
                        <div class="checkout-card mb-4">
                            <h2 class="h5 mb-4">
                                Información Personal
                            </h2>
                            <form wire:submit.prevent="actualizarPerfil">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="nombre" class="form-label">Nombre *</label>
                                        <input type="text" class="form-control @error('nombre') is-invalid @enderror" wire:model="nombre">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="perfApellido" class="form-label">Apellido *</label>
                                        <input type="text" class="form-control @error('apellido') is-invalid @enderror" wire:model="apellido">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="perfEmail" class="form-label">Correo electrónico *</label>
                                        <input type="email" class="form-control @error('email') is-invalid @enderror" wire:model="email" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="perfTelefono" class="form-label">Teléfono *</label>
                                        <input type="tel" class="form-control @error('celular') is-invalid @enderror" wire:model="celular">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="perfFechaNacimiento" class="form-label">Fecha de nacimiento (opcional)</label>
                                        <input type="date" class="form-control @error('fecha_nacimiento') is-invalid @enderror" wire:model="fecha_nacimiento">
                                    </div>
                                </div>
                                <button type="submit" class="btn-caprixo mt-3">Guardar cambios</button>
                            </form>
                        </div>

                        <div class="checkout-card">
                            <h2 class="h5 mb-4">
                                Cambiar Contraseña
                            </h2>
                            <form wire:submit.prevent="actualizarPassword">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label for="password_actual" class="form-label">Contraseña Actual *</label>
                                        <input type="password" class="form-control @error('password_actual') is-invalid @enderror" wire:model="password_actual">
                                        @error('password_actual') 
                                            <span class="text-danger">{{$message}}</span>
                                        @enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label for="password" class="form-label">Nueva Contraseña *</label>
                                        <input type="password" class="form-control @error('password') is-invalid @enderror" wire:model="password" minlength="6">
                                        @error('password') 
                                            <span class="text-danger">{{$message}}</span>
                                        @enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label for="password_confirmation" class="form-label">Confirmar Nueva *</label>
                                        <input type="password" class="form-control @error('password_confirmation') is-invalid @enderror" wire:model="password_confirmation" minlength="6">
                                        @error('password_confirmation') 
                                            <span class="text-danger">{{$message}}</span>
                                        @enderror
                                    </div>
                                </div>
                                <button type="submit" class="btn-outline-verde mt-3">Actualizar contraseña</button>
                            </form>
                        </div>
                    </div>

                    <!-- ---------- MIS COMPRAS ---------- -->
                    <div class="account-panel @if($tag === 'compras') active @endif" id="panel-compras">
                        <div class="checkout-card">
                            <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
                                <h2 class="h5 mb-0">
                                    Historial de Compras
                                </h2>
                                <select class="form-select" id="filtroComprasEstado" style="max-width:200px;">
                                    <option value="">Todos los estados</option>
                                    <option value="pendiente">Pendiente de pago</option>
                                    <option value="pagado">Pagado</option>
                                    <option value="preparacion">En preparación</option>
                                    <option value="despacho">En despacho</option>
                                    <option value="entregado">Entregado</option>
                                    <option value="cancelado">Cancelado</option>
                                </select>
                            </div>
                            @if($totalPedidos > 0)
                                <div>
                                    @foreach($this->pedidos as $pedido)
                                        <div class="order-card">
                                            <div class="order-head">
                                                <div>
                                                    <span class="fw-bold" style="color:var(--verde-oscuro);">
                                                        CX-{{Str::padLeft($pedido->id, 6, "0")}}
                                                    </span>
                                                    <span class="small ms-2" style="color:#849486;">
                                                        {{$pedido->created_at}}
                                                    </span>
                                                </div>
                                                <span class="badge-pedido {{$colores[$pedido->estado->id]}}">
                                                    {{ucwords($pedido->estado->titulo)}}
                                                </span>
                                            </div>
                                            <div class="small" style="color:#5a6b5f;">
                                                {{$totalPedidos}} producto
                                                @if($totalPedidos > 1)
                                                s
                                                @endif 
                                                &middot; <strong style="color:var(--rojo);">
                                                    ${{number_format($pedido->total, 0, ',', '.')}}
                                                </strong>
                                            </div>
                                            <div class="order-thumbs">
                                                @foreach($pedido->pedidoProductos as $producto)
                                                    <img src="{{$producto->subproducto->imagen}}" alt="{{$producto->subproducto->slug}}">
                                                @endforeach
                                            </div>
                                        </div>                                    
                                    @endforeach
                                </div>
                            @elseif($totalPedidos === 0)
                                <div class="text-center py-5 ">
                                    <p class="fw-bold mb-1" style="color:var(--verde-oscuro);">
                                        Aún no tienes pedidos
                                    </p>
                                    <p class="small mb-3" style="color:#849486;">
                                        Cuando hagas tu primera compra, aparecerá aquí.
                                    </p>
                                    <a href="{{route('productos')}}" class="btn-caprixo">
                                        Ver Productos
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- ---------- MIS DIRECCIONES ---------- -->
                    <div class="account-panel @if($tag === 'direcciones') active @endif" id="panel-direcciones">
                        <div class="checkout-card">
                            <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
                                <h2 class="h5 mb-0">
                                    Direcciones Guardadas
                                </h2>
                                <button type="button" class="btn-caprixo" data-bs-toggle="modal" data-bs-target="#modalDireccion" id="btnNuevaDireccion">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" style="vertical-align:-2px;margin-right:4px;">
                                        <line x1="12" y1="5" x2="12" y2="19" />
                                        <line x1="5" y1="12" x2="19" y2="12" />
                                    </svg>
                                    Agregar Dirección
                                </button>
                            </div>
                            <div>
                                @foreach($direcciones as $direccion)
                                    <div class="address-card @if($direccion->predeterminado === true) predeterminada @endif">
                                        <div class="acciones">
                                            <button type="button" class="icon-btn edit" data-editar-dir="${d.id}" aria-label="Editar ${d.alias}" style="width:32px;height:32px;border-radius:8px;border:1.5px solid #e2dabc;background:#fff;display:flex;align-items:center;justify-content:center;color:var(--verde-oscuro);">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                    <path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z"/>
                                                </svg>
                                            </button>
                                            <button type="button" class="icon-btn delete" data-eliminar-dir="${d.id}" aria-label="Eliminar ${d.alias}" style="width:32px;height:32px;border-radius:8px;border:1.5px solid #e2dabc;background:#fff;display:flex;align-items:center;justify-content:center;color:var(--rojo);">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M3 6h18"/>
                                                    <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                                </svg>
                                            </button>
                                        </div>
                                        <div class="alias">
                                            Casa @if($direccion->predeterminado === true)<span class="badge-dorado">Predeterminada</span>@endif
                                        </div>
                                        <div class="direccion">
                                            {{ucfirst($direccion->calle)}} {{ucfirst($direccion->numero)}} &mdash; {{ucfirst($direccion->comuna)}}, {{ucfirst($direccion->ciudad)}}
                                        </div>
                                        <div class="direccion">
                                            {{ucfirst($direccion->indicacion)}}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- ---------- MIS PROMOCIONES ---------- -->
                    <div class="account-panel @if($tag === 'ofertas') active @endif" id="panel-promociones">
                        <div class="checkout-card mb-4">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-2">
                                <div>
                                    <h2 class="h5 mb-1">
                                        Puntos Caprixo
                                    </h2>
                                    <p class="small mb-0" style="color:#849486;">
                                        Acumulas 1 punto por cada $100 en compras entregadas.
                                    </p>
                                </div>
                                <div class="text-end">
                                    <div class="h4 mb-0 text-rojo" id="accPuntosTotal">
                                        0
                                    </div>
                                    <div class="small" style="color:#849486;">
                                        puntos disponibles
                                    </div>
                                </div>
                            </div>
                            <div class="points-bar mt-3">
                                <div class="points-bar-fill" id="puntosBarFill" style="width:0%;">

                                </div>
                            </div>
                            <p class="small mt-2 mb-0" id="puntosSiguienteNivel" style="color:#5a6b5f;">

                            </p>
                        </div>

                        <h2 class="h5 mb-3">
                            Promociones Disponibles
                        </h2>
                        <div class="promo-card">
                            <div class="promo-code">
                                BIENVENIDO10
                            </div>
                            <div class="promo-desc">
                                10% de descuento en tu próxima compra
                            </div>
                            <div class="promo-vence">
                                Válido hasta agotar stock de bienvenida
                            </div>
                            <button type="button" class="btn-copiar-promo" data-copiar="BIENVENIDO10">
                                Copiar Código
                            </button>
                        </div>
                        <div class="promo-card" style="background:linear-gradient(135deg, #7a4b12, var(--dorado));">
                            <div class="promo-code" style="color:#fff;">
                                ENVIOGRATIS
                            </div>
                            <div class="promo-desc">
                                Envío gratis sin monto mínimo esta semana
                            </div>
                            <div class="promo-vence">
                                Vence el 24 de agosto de 2026
                            </div>
                            <button type="button" class="btn-copiar-promo" data-copiar="ENVIOGRATIS" style="background:var(--verde-oscuro);color:var(--crema);">
                                Copiar Código
                            </button>
                        </div>
                        <div class="promo-card" style="background:linear-gradient(135deg, #6b0d13, var(--rojo));">
                            <div class="promo-code" style="color:#fff;">
                                CAPRIXO15
                            </div>
                            <div class="promo-desc">
                                15% de descuento por ser cliente frecuente
                            </div>
                            <div class="promo-vence">
                                Vence el 31 de agosto de 2026
                            </div>
                            <button type="button" class="btn-copiar-promo" data-copiar="CAPRIXO15" style="background:var(--dorado);color:var(--verde-oscuro);">
                                Copiar Código
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- =============== MODAL: AGREGAR / EDITAR DIRECCIÓN =============== -->
    <div wire:ignore.self class="modal fade" id="modalDireccion" tabindex="-1" aria-labelledby="modalDireccionLabel" aria-hidden="true" role="dialog">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius:16px;border:none;overflow:hidden;">
                <div class="modal-header" style="background:var(--verde);color:var(--crema);border-bottom:none;">
                    <h2 class="modal-title h5 mb-0" id="modalDireccionTitulo" style="font-family:var(--font-display);">
                        Agregar Dirección
                    </h2>
                    <button type="button" class="btn-close" style="filter:invert(1) grayscale(1) brightness(2);" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <form wire:submit.prevent="agregarDireccion">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="alias" class="form-label">Alias *</label>
                                <input type="text" class="form-control @error('alias') is-invalid @enderror" placeholder="Ej: Casa, Trabajo" wire:model="alias">
                            </div>
                            <div class="col-md-6">
                                <label for="tipo_vivienda" class="form-label">Tipo Vivienda *</label>
                                <input class="form-control @error('tipo_vivienda') is-invalid @enderror" wire:model="tipo_vivienda">
                            </div>
                            <div class="col-md-6">
                                <label for="comuna" class="form-label">Comuna *</label>
                                <select class="form-select @error('comuna') is-invalid @enderror" wire:model="comuna">
                                    <option value="">Selecciona</option>
                                    <option value="quilicura">Quilicura</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="ciudad" class="form-label">Ciudad *</label>
                                <select class="form-select @error('ciudad') is-invalid @enderror" wire:model="ciudad">
                                    <option value="">Selecciona</option>
                                    <option value="santiago">Santiago</option>
                                </select>
                            </div>                            
                            <div class="col-md-8">
                                <label for="calle" class="form-label">Dirección *</label>
                                <input type="text" class="form-control @error('calle') is-invalid @enderror" placeholder="Calle" wire:model="calle">
                            </div>
                            <div class="col-md-4">
                                <label for="numero" class="form-label">Número *</label>
                                <input type="text" class="form-control @error('numero') is-invalid @enderror" wire:model="numero">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label" for="indicacion">Indicaciones</label>
                                <input type="text" class="form-control @error('indicacion') is-invalid @enderror" wire:model="indicacion">
                            </div>
                            <div class="col-md-12 form-check mt-2">
                                <input type="checkbox" class="form-check-input" wire:model="predeterminado">
                                <label class="form-check-label small" for="predeterminado">Usar como dirección predeterminada</label>
                            </div>
                        </div>
                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">
                                Cancelar
                            </button>
                            <button type="submit" class="btn-caprixo px-4">
                                Guardar Dirección
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>