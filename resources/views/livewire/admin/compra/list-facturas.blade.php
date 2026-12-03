@php
    $c = $this->contadores;
    $n = fn ($e) => (int) ($c['por_estado'][$e] ?? 0);
    $tarjetas = [
        'en_cola'     => ['En cola', 'Esperando al worker'],
        'procesando'  => ['Transcribiendo', 'La IA está leyendo'],
        'por_revisar' => ['Por revisar', 'Esperan tu aprobación'],
        'error'       => ['Con error', 'Requieren atención'],
        'aprobada'    => ['Aprobadas', 'Ya son compras'],
        'rechazada'   => ['Rechazadas', 'No se registraron'],
    ];
    $clp = fn ($v) => '$' . number_format((int) $v, 0, ',', '.');
    $badge = fn ($e) => match ($e) {
        'aprobada' => 'badge-activo', 'por_revisar' => 'badge-activo', 'error' => 'badge-inactivo', 'rechazada' => 'badge-inactivo', default => '',
    };
@endphp
<div @if($this->hayEnProceso) wire:poll.5s @endif>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Compras / <span>Facturas de proveedor</span></p>
            <h1>Facturas pre-cargadas</h1>
            <p>Seguimiento de las facturas subidas: transcripción, revisión y aprobación.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('compras.list') }}">Listado de compras</a>
            <a class="btn-caprixo px-3 py-2" style="text-decoration:none;" href="{{ route('compras.facturas.subir') }}">Subir facturas</a>
        </div>
    </div>

    @if(session('facturaAprobada'))
        <div class="alert alert-success">{{ session('facturaAprobada') }}</div>
    @endif
    @if($c['cola_detenida'])
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Hay facturas esperando en cola hace más de 2 minutos: puede que el worker de colas no esté corriendo (<code>php artisan queue:work</code>). Mientras tanto usa «Transcribir ahora» en cada fila.</span>
        </div>
    @endif
    @if($c['atascadas'] > 0)
        <div class="alert alert-danger d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>{{ $c['atascadas'] }} factura(s) llevan más de {{ config('facturas.atascada_min') }} min «transcribiendo» (atascadas).</span>
            <button type="button" class="btn btn-sm btn-danger" wire:click="reintentarAtascadas">Reintentar atascadas</button>
        </div>
    @endif

    <div class="row g-2 mb-3">
        @foreach($tarjetas as $clave => [$titulo, $sub])
            <div class="col-6 col-md-4 col-xl-2">
                <button type="button" class="w-100 text-start p-3 rounded border-0" wire:click="filtrarEstado('{{ $clave }}')"
                        style="background:{{ $estado === $clave ? '#e9dfb8' : '#f6f1de' }}; outline:{{ $estado === $clave ? '2px solid var(--verde-oscuro)' : 'none' }};">
                    <div class="small text-muted">{{ $titulo }}</div>
                    <strong style="font-size:1.5rem;">{{ $n($clave) }}</strong>
                    <div class="small text-muted d-none d-md-block">{{ $sub }}</div>
                </button>
            </div>
        @endforeach
    </div>
    <p class="small text-muted mb-3">Hoy: {{ $c['hoy'] }} cargas · promedio de transcripción (7 días): {{ $c['promedio_s'] }} s · tokens hoy: {{ number_format($c['tokens_hoy'], 0, ',', '.') }}</p>

    <div class="admin-panel">
        <div class="admin-toolbar">
            <div class="admin-toolbar-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="search" class="form-control" wire:model.live.debounce.400ms="buscar" placeholder="Proveedor, RUT, N° de factura o archivo…">
            </div>
            <input type="date" class="form-control" style="max-width:170px;" wire:model.live="desde" title="Subidas desde">
            <input type="date" class="form-control" style="max-width:170px;" wire:model.live="hasta" title="Subidas hasta">
            <select class="form-select" style="max-width:190px;" wire:model.live="estado" data-sin-buscar>
                <option value="">Todos los estados</option>
                @foreach(\App\Models\FacturaCarga::ESTADOS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
        </div>

        @if($cargas->isEmpty())
            <div class="text-center py-5">
                <p class="fw-bold mb-1" style="color:var(--verde-oscuro);">No hay facturas con estos filtros</p>
                <p class="small mb-0" style="color:#849486;">Sube una factura para comenzar.</p>
            </div>
        @else
            {{-- Escritorio: tabla --}}
            <div class="admin-table-wrap d-none d-lg-block">
                <table class="admin-table">
                    <thead><tr>
                        <th>Carga</th><th>Proveedor</th><th>Documento</th><th>Fecha doc.</th><th>Total</th><th>Estado</th><th>Proceso</th><th>Subida</th><th style="text-align:right;">Acciones</th>
                    </tr></thead>
                    <tbody>
                    @foreach($cargas as $f)
                        <tr wire:key="f-{{ $f->id }}">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if($f->esPdf())
                                        <span class="d-inline-flex align-items-center justify-content-center rounded" style="width:44px;height:44px;background:#f1e9d2;font-size:.7rem;font-weight:700;">PDF</span>
                                    @else
                                        <a href="{{ route('compras.facturas.archivo', $f->id) }}" target="_blank"><img src="{{ route('compras.facturas.archivo', $f->id) }}" alt="" loading="lazy" style="width:44px;height:44px;object-fit:cover;border-radius:6px;"></a>
                                    @endif
                                    <div><span class="cell-main">#{{ $f->id }}</span><div class="cell-sub text-truncate" style="max-width:130px;" title="{{ $f->archivo_nombre }}">{{ $f->archivo_nombre }}</div></div>
                                </div>
                            </td>
                            <td>
                                {{ $f->proveedor_nombre ? ucwords(mb_strtolower($f->proveedor_nombre)) : '—' }}
                                <div class="cell-sub">{{ $f->rutFormateado() ?? 'RUT sin leer' }} @if($f->proveedor_rut && !$f->proveedor_id && $f->estado !== 'aprobada')<span class="badge text-bg-info">nuevo</span>@endif</div>
                            </td>
                            <td>{{ $f->numero_documento ?? '—' }}<div class="cell-sub">{{ \App\Models\FacturaCarga::TIPOS_DOCUMENTO[$f->tipo_documento] ?? '' }}</div></td>
                            <td class="cell-sub">{{ $f->fecha_documento?->format('d-m-Y') ?? '—' }}</td>
                            <td class="cell-main">{{ $f->total ? $clp($f->total) : '—' }}</td>
                            <td>
                                <span class="badge-estado {{ $badge($f->estado) }}">{{ \App\Models\FacturaCarga::ESTADOS[$f->estado] ?? $f->estado }}</span>
                                @if(!empty($f->advertencias) && $f->estado === 'por_revisar')<div class="cell-sub text-warning">{{ count($f->advertencias) }} advertencia(s)</div>@endif
                                @if($f->estado === 'error')<div class="cell-sub text-danger" style="max-width:220px;white-space:normal;">{{ \Illuminate\Support\Str::limit($f->error_mensaje, 90) }}</div>@endif
                                @if($f->estado === 'aprobada' && $f->compra_id)<div class="cell-sub">CX-{{ str_pad($f->compra_id, 6, '0', STR_PAD_LEFT) }}</div>@endif
                            </td>
                            <td class="cell-sub">
                                Intentos: {{ $f->intentos }}
                                @if($f->duracion_ms)<div>{{ round($f->duracion_ms / 1000, 1) }} s · {{ number_format(($f->tokens_entrada ?? 0) + ($f->tokens_salida ?? 0), 0, ',', '.') }} tok</div>@endif
                                @if($f->confianza !== null)<div>Confianza {{ $f->confianza }}%</div>@endif
                            </td>
                            <td class="cell-sub">{{ $f->created_at->format('d-m-Y H:i') }}<div>{{ $f->usuario->name ?? '' }}</div></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1 justify-content-end">
                                    @if(in_array($f->estado, ['por_revisar', 'error', 'aprobada', 'rechazada']))
                                        <a class="btn btn-sm {{ $f->estado === 'por_revisar' ? 'btn-success' : 'btn-outline-secondary' }}" href="{{ route('compras.facturas.revisar', $f->id) }}">{{ $f->estado === 'por_revisar' ? 'Revisar' : 'Ver' }}</a>
                                    @endif
                                    @if(in_array($f->estado, ['en_cola', 'error', 'procesando']))
                                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="procesarAhora({{ $f->id }})" wire:loading.attr="disabled" wire:target="procesarAhora({{ $f->id }})">Transcribir ahora</button>
                                    @endif
                                    @if(in_array($f->estado, ['error', 'por_revisar']))
                                        <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="reintentar({{ $f->id }})">Reintentar</button>
                                    @endif
                                    @if(in_array($f->estado, ['por_revisar', 'error', 'en_cola']))
                                        <button type="button" class="btn btn-sm btn-outline-danger" wire:click="pedirRechazo({{ $f->id }})">Rechazar</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Celular / tablet: tarjetas --}}
            <div class="d-lg-none">
                @foreach($cargas as $f)
                    <div class="border rounded p-3 mb-2" wire:key="fm-{{ $f->id }}">
                        <div class="d-flex gap-2">
                            @if($f->esPdf())
                                <span class="d-inline-flex align-items-center justify-content-center rounded flex-shrink-0" style="width:56px;height:56px;background:#f1e9d2;font-size:.75rem;font-weight:700;">PDF</span>
                            @else
                                <img src="{{ route('compras.facturas.archivo', $f->id) }}" alt="" loading="lazy" class="flex-shrink-0" style="width:56px;height:56px;object-fit:cover;border-radius:6px;">
                            @endif
                            <div class="flex-grow-1" style="min-width:0;">
                                <div class="d-flex justify-content-between gap-2">
                                    <strong class="text-truncate">{{ $f->proveedor_nombre ? ucwords(mb_strtolower($f->proveedor_nombre)) : 'Carga #' . $f->id }}</strong>
                                    <span class="badge-estado {{ $badge($f->estado) }} flex-shrink-0">{{ \App\Models\FacturaCarga::ESTADOS[$f->estado] ?? $f->estado }}</span>
                                </div>
                                <div class="small text-muted">
                                    {{ $f->numero_documento ? 'N° ' . $f->numero_documento : 'Sin número' }} · {{ $f->fecha_documento?->format('d-m-Y') ?? 'sin fecha' }} · <strong>{{ $f->total ? $clp($f->total) : '—' }}</strong>
                                </div>
                                <div class="small text-muted">Subida {{ $f->created_at->format('d-m H:i') }} · intentos {{ $f->intentos }}@if($f->duracion_ms) · {{ round($f->duracion_ms / 1000, 1) }} s @endif</div>
                                @if($f->estado === 'error')<div class="small text-danger">{{ \Illuminate\Support\Str::limit($f->error_mensaje, 120) }}</div>@endif
                                @if(!empty($f->advertencias) && $f->estado === 'por_revisar')<div class="small text-warning">{{ count($f->advertencias) }} advertencia(s)</div>@endif
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            @if(in_array($f->estado, ['por_revisar', 'error', 'aprobada', 'rechazada']))
                                <a class="btn btn-sm {{ $f->estado === 'por_revisar' ? 'btn-success' : 'btn-outline-secondary' }}" href="{{ route('compras.facturas.revisar', $f->id) }}">{{ $f->estado === 'por_revisar' ? 'Revisar' : 'Ver' }}</a>
                            @endif
                            @if(in_array($f->estado, ['en_cola', 'error', 'procesando']))
                                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="procesarAhora({{ $f->id }})">Transcribir ahora</button>
                            @endif
                            @if(in_array($f->estado, ['error', 'por_revisar']))
                                <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="reintentar({{ $f->id }})">Reintentar</button>
                            @endif
                            @if(in_array($f->estado, ['por_revisar', 'error', 'en_cola']))
                                <button type="button" class="btn btn-sm btn-outline-danger" wire:click="pedirRechazo({{ $f->id }})">Rechazar</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="admin-table-wrap mt-3">
                @if($cargas->hasPages()){{ $cargas->links() }}@endif
            </div>
        @endif
    </div>

    {{-- Rechazar --}}
    <div wire:ignore.self class="modal fade admin-modal" id="modalRechazarFactura" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Rechazar factura</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                <div class="modal-body">
                    <label class="form-label">Motivo</label>
                    <textarea class="form-control" rows="3" wire:model="rechazoMotivo" placeholder="Ej.: duplicada, ilegible, no corresponde a la empresa…"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" wire:click="rechazar">Rechazar</button>
                </div>
            </div>
        </div>
    </div>
</div>
