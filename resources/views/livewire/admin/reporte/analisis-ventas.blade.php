@php
    $f = $this->filtros;
    $o = $this->opciones;
    $pv = $this->previa;
    $actual = $this->actual;
    $clp = fn ($n) => '$' . number_format((float) $n, 0, ',', '.');
    $num = fn ($n) => number_format((float) $n, 0, ',', '.');
    $enCurso = $this->historial->contains(fn ($a) => $a->enCurso());
    $listaNombre = fn (string $clave) => collect($o[$clave] ?? [])->pluck('titulo', 'id');
    $chips = [
        'categorias'  => ['Categorías', $listaNombre('categorias')],
        'productos'   => ['Productos', $listaNombre('productos')],
        'proveedores' => ['Proveedores', $listaNombre('proveedores')],
        'materias'    => ['Materias primas', $listaNombre('materias')],
    ];
    $queryF = ['f' => $f];
@endphp
<div @if($enCurso) wire:poll.4s @endif>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Ventas / <span>Análisis de ventas</span></p>
            <h1>Análisis de ventas con Claude</h1>
            <p>Elige el período y los filtros, exporta el detalle a Excel y pide a Claude qué productos se venden más, en qué días, qué producir cada día y qué reponer.</p>
        </div>
    </div>

    {{-- ===================== Filtros ===================== --}}
    <div class="admin-panel mb-3">
        <div class="admin-panel-head"><h2>1. Datos a analizar</h2></div>
        <div class="px-3 pb-3">
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-2"><label class="form-label small mb-0">Desde</label><input type="date" class="form-control form-control-sm" wire:model.live="f.desde"></div>
                <div class="col-6 col-md-2"><label class="form-label small mb-0">Hasta</label><input type="date" class="form-control form-control-sm" wire:model.live="f.hasta"></div>
                <div class="col-12 col-md-4">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Rangos rápidos">
                        <button type="button" class="btn btn-outline-secondary" wire:click="rango('7')">7 días</button>
                        <button type="button" class="btn btn-outline-secondary" wire:click="rango('30')">30 días</button>
                        <button type="button" class="btn btn-outline-secondary" wire:click="rango('90')">90 días</button>
                        <button type="button" class="btn btn-outline-secondary" wire:click="rango('180')">6 meses</button>
                        <button type="button" class="btn btn-outline-secondary" wire:click="rango('anio')">Este año</button>
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">Origen del producto</label>
                    <select class="form-select form-select-sm" wire:model.live="f.origen" data-sin-buscar>
                        <option value="">Todos</option>
                        <option value="propia">Fabricación propia</option>
                        <option value="reventa">Reventa (otros fabricantes)</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">Tipo de entrega</label>
                    <select class="form-select form-select-sm" wire:model.live="f.tipo_entrega" data-sin-buscar>
                        <option value="">Todos</option>
                        @foreach($o['entregas'] ?? [] as $t)<option value="{{ $t }}">{{ ucfirst($t) }}</option>@endforeach
                    </select>
                </div>
            </div>

            <div class="row g-2 mt-1">
                <div class="col-12 col-md-3">
                    <label class="form-label small mb-0">Agregar categoría</label>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($o['categorias'] ?? [] as $c)
                            <div class="form-check form-check-inline m-0">
                                <input class="form-check-input" type="checkbox" id="cat{{ $c['id'] }}" value="{{ $c['id'] }}" wire:model.live="f.categorias">
                                <label class="form-check-label small" for="cat{{ $c['id'] }}">{{ ucfirst($c['titulo']) }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
                @foreach(['productos' => ['Producto', 'productos'], 'proveedores' => ['Proveedor', 'proveedores'], 'materias' => ['Materia prima', 'materias']] as $clave => [$etq, $opc])
                    <div class="col-12 col-md-3" wire:key="ag-{{ $clave }}">
                        <label class="form-label small mb-0">Agregar {{ strtolower($etq) }}</label>
                        <select class="form-select form-select-sm" wire:model.live="agregar.{{ $clave }}" data-buscar>
                            <option value="">— Buscar y agregar —</option>
                            @foreach($o[$opc] ?? [] as $x)@if(!in_array($x['id'], $f[$clave]))<option value="{{ $x['id'] }}">{{ $x['titulo'] }}</option>@endif @endforeach
                        </select>
                    </div>
                @endforeach
            </div>

            @foreach($chips as $clave => [$etq, $nombres])
                @if($clave !== 'categorias' && count($f[$clave]))
                    <div class="mt-2 d-flex flex-wrap align-items-center gap-1">
                        <span class="small text-muted me-1">{{ $etq }}:</span>
                        @foreach($f[$clave] as $id)
                            <span class="badge text-bg-light border" wire:key="chip-{{ $clave }}-{{ $id }}">{{ $nombres[$id] ?? '#' . $id }}
                                <button type="button" class="btn-close ms-1" style="font-size:.55rem" aria-label="Quitar" wire:click="quitar('{{ $clave }}', {{ $id }})"></button></span>
                        @endforeach
                    </div>
                @endif
            @endforeach
            <p class="small text-muted mb-0 mt-2">Si eliges proveedores o materias primas se incluyen los productos que las usan en su receta o que se compran a ese proveedor.</p>

            <details class="mt-2">
                <summary class="small" style="cursor:pointer">Más opciones</summary>
                <div class="row g-2 mt-1">
                    <div class="col-12 col-md-6">
                        <label class="form-label small mb-0">Incluir pedidos en estado</label>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($o['estados'] ?? [] as $e)
                                <div class="form-check form-check-inline m-0">
                                    <input class="form-check-input" type="checkbox" id="est{{ $e['id'] }}" value="{{ $e['id'] }}" wire:model.live="f.estados">
                                    <label class="form-check-label small" for="est{{ $e['id'] }}">{{ $e['titulo'] }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small mb-0">Días de cobertura a reponer</label>
                        <input type="number" min="1" max="60" class="form-control form-control-sm" wire:model.live.debounce.500ms="f.dias_cobertura">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label small mb-0">Notas para Claude (opcional)</label>
                        <input type="text" maxlength="600" class="form-control form-control-sm" wire:model.blur="f.notas" placeholder="Ej: la semana del 15 hubo feriado largo">
                    </div>
                </div>
            </details>
        </div>

        <div class="px-3 pb-3 d-flex flex-wrap align-items-center gap-2" style="border-top:1px solid #e5dfc6;padding-top:.75rem">
            <div class="me-auto small">
                <span class="fw-semibold">{{ $num($pv['pedidos']) }}</span> pedidos ·
                <span class="fw-semibold">{{ $num($pv['unidades']) }}</span> unidades ·
                <span class="fw-semibold">{{ $clp($pv['ingresos']) }}</span> con estos filtros
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="limpiar">Limpiar filtros</button>
            <a class="btn btn-sm btn-outline-verde @if(!$pv['lineas']) disabled @endif" href="{{ route('analisis.ventas.excel', $queryF) }}">Exportar Excel</a>
            <a class="btn btn-sm btn-outline-secondary @if(!$pv['lineas']) disabled @endif" href="{{ route('analisis.ventas.json', $queryF) }}">Descargar JSON</a>
            <button type="button" class="btn-caprixo px-3 py-1" wire:click="analizar" wire:loading.attr="disabled" wire:target="analizar" @disabled(!$pv['lineas'])>
                <span wire:loading.remove wire:target="analizar">Analizar con Claude</span><span wire:loading wire:target="analizar">Enviando…</span>
            </button>
        </div>
    </div>

    {{-- ===================== Resultado ===================== --}}
    <div class="row g-3">
        <div class="col-12 col-xl-9">
            <div class="admin-panel">
                <div class="admin-panel-head d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h2>2. Conclusión de Claude</h2>
                    @if($actual && $actual->estado === 'listo')
                        <div class="d-flex gap-2">
                            <a class="btn btn-sm btn-outline-verde" href="{{ route('analisis.ventas.pdf', $actual->id) }}" target="_blank" rel="noopener">Ver PDF</a>
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('analisis.ventas.pdf', ['analisis' => $actual->id, 'descargar' => 1]) }}">Descargar PDF</a>
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('analisis.ventas.excel.analisis', $actual->id) }}">Excel del período</a>
                        </div>
                    @endif
                </div>
                <div class="px-3 pb-3">
                    @if(!$actual)
                        <p class="text-muted mb-0">Aún no hay un análisis seleccionado. Define los filtros y pulsa «Analizar con Claude», o abre uno del historial.</p>
                    @elseif($actual->enCurso())
                        <div class="d-flex align-items-center gap-2 py-4">
                            <div class="spinner-border spinner-border-sm" role="status"></div>
                            <span>Claude está analizando las ventas ({{ \App\Models\AnalisisVenta::ESTADOS[$actual->estado] }})… Esto puede tardar uno o dos minutos; la página se actualiza sola.</span>
                        </div>
                        @if($actual->error)<p class="small text-muted">{{ $actual->error }}</p>@endif
                    @elseif($actual->estado === 'error')
                        <div class="alert alert-danger small">{{ $actual->error ?: 'No se pudo generar el análisis.' }}</div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="reintentar({{ $actual->id }})">Reintentar</button>
                    @else
                        <div class="small text-muted mb-2">
                            {{ $actual->titulo }} · generado {{ $actual->updated_at->format('d-m-Y H:i') }} · {{ $actual->modelo }}
                            @if($actual->tokens_entrada) · {{ $num($actual->tokens_entrada) }} tokens de entrada / {{ $num($actual->tokens_salida) }} de salida @endif
                        </div>
                        <div class="md-conclusion">{!! \Illuminate\Support\Str::markdown($actual->conclusion, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-3">
            <div class="admin-panel">
                <div class="admin-panel-head"><h2>Historial</h2></div>
                <div class="px-3 pb-3">
                    @forelse($this->historial as $h)
                        <div class="py-2 border-bottom" wire:key="h-{{ $h->id }}">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <button type="button" class="btn btn-link p-0 text-start small fw-semibold {{ $verId === $h->id ? 'text-decoration-underline' : '' }}" wire:click="ver({{ $h->id }})">{{ $h->titulo }}</button>
                                <button type="button" class="btn-close" style="font-size:.6rem" aria-label="Eliminar" wire:click="eliminar({{ $h->id }})" wire:confirm="¿Eliminar este análisis?"></button>
                            </div>
                            <div class="small text-muted">{{ $h->created_at->format('d-m-Y H:i') }} · {{ \App\Models\AnalisisVenta::ESTADOS[$h->estado] ?? $h->estado }}</div>
                        </div>
                    @empty
                        <p class="small text-muted mb-0">Todavía no has generado análisis.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <style>
        .md-conclusion h2 { font-size: 1.1rem; margin-top: 1.4rem; padding-bottom: .25rem; border-bottom: 1px solid #e5dfc6; }
        .md-conclusion h3 { font-size: 1rem; margin-top: 1rem; }
        .md-conclusion table { width: 100%; border-collapse: collapse; font-size: .85rem; margin: .6rem 0; display: block; overflow-x: auto; }
        .md-conclusion th, .md-conclusion td { border: 1px solid #e5dfc6; padding: .3rem .5rem; vertical-align: top; }
        .md-conclusion th { background: #faf6e8; text-align: left; }
        .md-conclusion ul { padding-left: 1.2rem; }
    </style>
</div>
