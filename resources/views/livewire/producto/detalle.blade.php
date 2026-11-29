<div>

    @if(empty($subproducto))
    
        <!-- =============== ESTADO: PRODUCTO NO ENCONTRADO =============== -->
        <section class="section text-center">
            <div class="container-xl">
                <div class="sello mx-auto mb-4" style="width:96px;height:96px;">
                    <span style="font-size:2rem;">?</span>
                </div>
                <h1 class="h3 mb-2">No encontramos ese producto</h1>
                <p class="section-sub mx-auto mb-4">Puede que el enlace esté incompleto o el producto ya no esté disponible.</p>
                <a href="{{route('productos')}}" wire:navigate class="btn-caprixo px-4 py-3 fs-6">Volver a la tienda</a>
            </div>
        </section>
    
    @elseif(!empty($subproducto))

        <!-- =============== DETALLE DE PRODUCTO =============== -->
        <div>
            <section class="section-tight">
                <div class="container-xl">
                    <div class="row g-5">

                        <!-- Galería -->
                        <div class="col-lg-6">
                            <div class="pdp-gallery">
                                <div class="pdp-main-image">
                                <img id="pdpImagenPrincipal" src="{{$subproducto->imagen}}" alt="{{ucwords($subproducto->subtitulo)}}">
                                </div>
                                <div id="pdpThumbs" class="pdp-thumbs">
                                    @foreach($subproducto->imagenes as $i => $imagen)
                                        <button type="button" class="@if($i === 0) active @endif" data-src="{{$imagen->imagen}}" aria-label="Ver imagen {{ucwords($imagen->titulo)}}">
                                            <img src="{{$imagen->imagen}}" alt="{{ucwords($imagen->titulo)}}">
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Información -->
                        <div class="col-lg-6">
                        <span id="pdpCategoria" class="cat-tag position-static d-inline-block mb-3">
                            {{ucwords($subproducto->producto->subcategoria->categoria->titulo)}} - {{ucwords($subproducto->producto->subcategoria->titulo)}}
                        </span>
                        <h1 id="pdpNombre" class="mb-2">
                            {{ucwords($subproducto->producto->titulo)}} - {{ucwords($subproducto->subtitulo)}}
                        </h1>
                        <p id="pdpPrecio" class="price mb-3" style="font-size:1.75rem;">
                            ${{number_format($subproducto->precio, 0, ',', '.')}}
                        </p>
                        <p id="pdpDescripcion" class="section-sub mb-4">
                            {{ucfirst($subproducto->descripcion)}}
                        </p>

                        <!-- Características destacadas -->
                        <ul id="pdpCaracteristicas" class="list-unstyled d-flex flex-column gap-2 mb-4">
                            @foreach($subproducto->atributosEspecificos as $atributoEspecifico)
                                <li class="d-flex gap-2 align-items-start">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#C9911B" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex:none;"><polyline points="20 6 9 17 4 12"/></svg>
                                    <span>{{ucfirst($atributoEspecifico->valor)}}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="repulgue my-4" style="--repulgue-color: var(--crema-2);"></div>

                            <!-- Selector de cantidad + agregar al carro -->
                            <form id="formAgregarProducto" class="d-flex flex-wrap align-items-center gap-3 mb-2" onsubmit="return false;">
                                <div>
                                    <label for="pdpCantidad" class="form-label mb-1">Cantidad</label>
                                    <div class="qty-control qty-control-lg">
                                        <button type="button" wire:click="updateCantidad('dec')">&minus;</button>
                                        <input type="number" class="qty-input" value="1" min="1" max="20" inputmode="numeric" wire:model="cantidad">
                                        <button type="button" wire:click="updateCantidad('inc')">&plus;</button>
                                    </div>
                                </div>
                                <div class="flex-grow-1" style="min-width:200px;">
                                    <label class="form-label mb-1 d-block">&nbsp;</label>
                                    <button type="button" class="btn-rojo w-100 py-2" wire:click="addCarro({{$subproducto->id}}, {{$subproducto->precio}}, '{{$subproducto->producto->subcategoria->categoria->titulo}}', '{{$subproducto->producto->subcategoria->titulo}}', '{{$subproducto->producto->titulo}}', '{{$subproducto->subtitulo}}', '{{$subproducto->imagen}}')">
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px; margin-right:6px;"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                                        Añadir al carrito
                                    </button>
                                </div>
                            </form>
                            
                            <p id="pdpSubtotalPreview" class="small mb-4" style="color:#5a6b5f;"></p>

                            <div id="pdpConfirmacion" class="alert d-flex align-items-center gap-2 py-2 px-3 d-none" role="status" style="background: var(--crema-2); border: 1px solid var(--dorado-suave); color: var(--verde-oscuro);">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--verde)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                <span id="pdpConfirmacionTexto">Producto agregado al carro.</span>
                            </div>

                            <ul class="list-unstyled d-flex flex-column gap-2 mt-4 small" style="color:#5a6b5f;">
                                <li class="d-flex gap-2 align-items-center">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#004B26" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                    Despacho en 30–60 min dentro de Quilicura y alrededores
                                </li>
                                <li class="d-flex gap-2 align-items-center">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#004B26" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    También disponible para retiro en tienda sin costo
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Ficha técnica -->
            <section class="section-tight bg-crema-2">
                <div class="container-xl">
                <div class="row g-5">
                    <div class="col-lg-5">
                    <p class="section-eyebrow mb-1">Ficha técnica</p>
                    <h2 class="section-title mb-2">Atributos y características</h2>
                    <p class="section-sub mb-0">Todo lo que necesitas saber antes de agregarlo a tu pedido.</p>
                    </div>
                    <div class="col-lg-7">
                    <div class="info-card p-0 overflow-hidden">
                        <table class="table table-borderless mb-0 pdp-attr-table">
                            <tbody id="pdpAtributos">
                                @foreach($subproducto->atributos as $atributo)
                                    <tr>
                                        <td>{{ucwords($atributo->titulo)}}</td>
                                        <td>{{ucfirst($atributo->valor)}}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    </div>
                </div>
                </div>
            </section>

            <!-- Productos relacionados -->
            {{-- <section class="section-tight">
                <div class="container-xl">
                <div class="d-flex align-items-end justify-content-between flex-wrap gap-2 mb-4">
                    <div>
                    <p class="section-eyebrow mb-1">Combina tu pedido</p>
                    <h2 class="section-title mb-0">También te puede interesar</h2>
                    </div>
                    <a href="{{route('productos')}}" wire:navigate class="btn-outline-verde">Ver todo el catálogo</a>
                </div>
                <div class="row g-4">
                    <div class="col-sm-6 col-lg-3">
                        <div class="product-card">
                            <a href="{{route('detalle', [1])}}" wire:navigate class="text-decoration-none">
                                <div class="thumb">
                                    <span class="cat-tag">Categoría</span>
                                    <img src="https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?auto=format&fit=crop&w=900&q=80" alt="Nombre Producto" loading="lazy">
                                </div>
                            </a>
                            <div class="body">
                                <a href="{{route('detalle', [1])}}" wire:navigate class="text-decoration-none">
                                    <h3 style="color:var(--verde-oscuro);">Nombre</h3>
                                </a>
                                <p class="desc">Descripción</p>
                                <div class="foot">
                                    <span class="price">$1.000</span>
                                    <button type="button" class="btn-add" data-add-to-cart="${p.id}">Añadir</button>
                                </div>
                            </div>
                        </div>
                    </div>                    
                </div>
                </div>
            </section> --}}
        </div>
    @endempty
</div>