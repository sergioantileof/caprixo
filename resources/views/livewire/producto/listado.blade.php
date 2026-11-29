<div>
    <!-- =============== FILTROS DE CATEGORÍA =============== -->
    <div class="container-xl">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 py-4"
            style="position: sticky; top: 0; z-index: 20; background: var(--crema);">
            <div class="category-pills" role="tablist" aria-label="Filtrar por categoría">
                <button type="button" class="category-pill @if($categoriaId === '') active @endif" wire:click="showSubcategoria(0)">Todos</button>
                @foreach($categoriasGenerales as $categoriaGeneral)
                    <button type="button" class="category-pill @if($categoriaId === $categoriaGeneral->slug) active @endif" wire:click="showSubcategoria('{{$categoriaGeneral->slug}}')">
                        {{App\Services\TextosService::generaTitulo($categoriaGeneral->titulo)}}
                    </button>
                @endforeach
            </div>
            <p class="small mb-0" style="color:#6b7a70;">
                <span id="totalProductosLabel">{{ $totalSubproductos }}</span> productos disponibles
            </p>
        </div>
    </div>
    @foreach($categorias as $categoria)
        @foreach ($categoria->subcategorias as $subcategoria)
            <section id="pizzas" class="section-tight catalog-section" data-section="pizzas">
                <div class="container-xl">
                    <div class="d-flex align-items-end justify-content-between flex-wrap gap-2 mb-4">
                        <div>
                            <p class="section-eyebrow mb-1">
                                {{ ucwords($categoria->titulo) }}
                            </p>
                            <h2 class="section-title mb-1">
                                {{App\Services\TextosService::generaTitulo($categoria->titulo, $subcategoria->titulo)}}
                            </h2>
                            <p class="section-sub mb-0">
                                {{ ucfirst($subcategoria->descripcion) }}
                            </p>
                        </div>
                    </div>
                    <div class="row g-4">
                        @foreach($subcategoria->productos as $producto)
                            @foreach($producto->subproductos as $subproducto)
                                <div class="col-sm-6 col-lg-3 product-item" data-cat="pizzas">
                                    <div class="product-card">
                                        <a href="{{ route('detalle', [$subproducto->slug]) }}" wire:navigate class="text-decoration-none">
                                            <div class="thumb">
                                                <span class="cat-tag">{{ ucwords($categoria->titulo) }}</span>
                                                <img src="{{ $subproducto->imagen }}" alt="Pizza Napolitana" loading="lazy">
                                            </div>
                                        </a>
                                        <div class="body">
                                            <a href="{{ route('detalle', [$subproducto->slug]) }}" wire:navigate class="text-decoration-none">
                                                <h3 style="color:var(--verde-oscuro);">
                                                    {{App\Services\TextosService::generaTitulo(NULL, NULL, $producto->titulo, $subproducto->subtitulo)}}
                                                </h3>
                                            </a>
                                            <p class="desc">
                                                {{ ucfirst($subproducto->descripcion) }}
                                            </p>
                                            <div class="foot">
                                                <span
                                                    class="price">${{ number_format($subproducto->precio, 0, ',', '.') }}
                                                </span>
                                                <button type="button" class="btn-add" data-add-to-cart="p1" wire:click="addCarro({{ $subproducto->id }}, {{ $subproducto->precio }}, '{{ $categoria->titulo }}', '{{ $subcategoria->titulo }}', '{{ $producto->titulo }}', '{{ $subproducto->subtitulo }}', '{{ $subproducto->imagen }}')">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                        stroke-width="2.2" stroke-linecap="round"
                                                        stroke-linejoin="round">
                                                        <circle cx="9" cy="21" r="1" />
                                                        <circle cx="20" cy="21" r="1" />
                                                        <path
                                                            d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                                                    </svg>
                                                    Añadir
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            </section>
        @endforeach
    @endforeach
</div>
