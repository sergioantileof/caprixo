@php
    $clp = fn ($v) => '$' . number_format((int) $v, 0, ',', '.');
    $estadoCarga = \App\Models\FacturaCarga::ESTADOS[$carga->estado] ?? $carga->estado;
    $suma = $this->sumaLineas();
    $difNeto = $suma - (int) ($enc['neto'] ?? 0);
    $esperado = (int) $enc['neto'] + (int) $enc['exento'] + (int) $enc['iva'] + (int) $enc['otros_impuestos'];
    $difTotal = $esperado - (int) $enc['total'];
    $cuadraNeto = abs($difNeto) <= max(3, count($lineas));
    $cuadraTotal = abs($difTotal) <= 3;
    $totalLin = count($lineas);
    $sinAsignar = collect($lineas)->where('sel', '')->count();
    $omitidas = collect($lineas)->where('sel', 'omitir')->count();
    $asignadas = $totalLin - $sinAsignar;
    $opc = $this->opciones;
    $advertencias = (array) ($carga->advertencias ?? []);
    $etqSel = function ($l) use ($opc) {
        return match (true) {
            $l['sel'] === '' => 'Sin asignar',
            $l['sel'] === 'omitir' => 'No se registra',
            $l['sel'] === 'nueva' => (match($l['nueva_categoria'] ?? '') { 'subproducto' => 'Nuevo producto (reventa): ', 'insumo' => 'Nuevo insumo: ', 'maquinaria' => 'Nueva maquinaria: ', default => 'Nueva materia prima: ' }) . ($l['nueva_titulo'] ?: $l['descripcion']),
            default => $opc['etq'][$l['sel']] ?? $l['sel'],
        };
    };
    $linea = $lineas[$actual] ?? null;
@endphp
<div>
<style>
    .rf-steps{display:flex;gap:6px;margin-bottom:.75rem}
    .rf-step{flex:1;border:1px solid #e5dfc6;background:#fff;border-radius:10px;padding:8px 10px;text-align:left;cursor:pointer;display:flex;gap:8px;align-items:center;min-width:0}
    .rf-step .n{width:24px;height:24px;border-radius:50%;background:#f1e9d2;font-weight:700;font-size:.78rem;display:flex;align-items:center;justify-content:center;flex-shrink:0}
    .rf-step.on{border-color:#004b26;background:#f3f8f4}.rf-step.on .n{background:#004b26;color:#fff}
    .rf-step.ok .n{background:#2f8f5b;color:#fff}
    .rf-step small{display:block;color:#849486;line-height:1.1}
    .rf-step b{display:block;font-size:.85rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .rf-chip{display:inline-flex;align-items:center;gap:4px;font-size:.75rem;font-weight:600;padding:2px 8px;border-radius:999px}
    .rf-chip.ok{background:#e3f3ea;color:#1f6b3a}.rf-chip.mal{background:#fbe5e3;color:#9b2c2c}.rf-chip.aviso{background:#fff1cf;color:#8a6d1d}
    .rf-sec{font-size:.7rem;text-transform:uppercase;letter-spacing:.06em;font-weight:700;color:var(--dorado);margin:0 0 6px}
    .rf-list{max-height:58vh;overflow:auto;border:1px solid #e5dfc6;border-radius:10px;background:#fff}
    .rf-li{display:flex;gap:8px;align-items:center;width:100%;border:0;border-bottom:1px solid #f0ead6;background:transparent;padding:7px 9px;text-align:left;cursor:pointer}
    .rf-li:hover{background:#faf6e8}.rf-li.on{background:#e8f1ea;box-shadow:inset 3px 0 0 #004b26}
    .rf-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;background:#d9a21b}
    .rf-dot.ok{background:#2f8f5b}.rf-dot.omit{background:#b8b8b8}
    .rf-li .t{min-width:0;flex:1;font-size:.82rem;line-height:1.15}
    .rf-li .t span{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .rf-li .t .s{color:#849486;font-size:.72rem}
    .rf-thumb{width:64px;height:64px;object-fit:cover;object-position:top;border:1px solid #d6cfae;border-radius:8px;background:#e9e4d2;display:block}
    .rf-nav{display:flex;flex-wrap:wrap;gap:8px;justify-content:space-between;align-items:center;margin-top:.75rem}
    @media (max-width:575.98px){.rf-step small{display:none}.rf-list{max-height:200px}}
</style>

    {{-- ===== Cabecera con miniatura ===== --}}
    <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
        <a href="{{ route('compras.facturas.archivo', $carga->id) }}" target="visorFactura" title="Abrir la factura en otra ventana" class="flex-shrink-0">
            @if($carga->esPdf())
                <span class="rf-thumb d-flex align-items-center justify-content-center fw-bold small">PDF</span>
            @else
                <img class="rf-thumb" src="{{ route('compras.facturas.archivo', $carga->id) }}" alt="Factura">
            @endif
        </a>
        <div class="flex-grow-1" style="min-width:0;">
            <p class="admin-breadcrumb mb-0"><a href="{{ route('compras.facturas') }}">Facturas</a> / <span>Carga #{{ $carga->id }}</span></p>
            <h1 class="mb-0" style="font-size:1.35rem;">Revisar factura
                <span class="badge-estado {{ in_array($carga->estado, ['aprobada', 'por_revisar']) ? 'badge-activo' : 'badge-inactivo' }}" style="font-size:.5em; vertical-align:middle;">{{ $estadoCarga }}</span>
            </h1>
            <p class="mb-0 small text-muted text-truncate">{{ $carga->archivo_nombre }}@if($carga->confianza !== null) · lectura {{ $carga->confianza }}%@endif</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-outline-secondary" target="visorFactura" href="{{ route('compras.facturas.archivo', $carga->id) }}">Ver factura en otra ventana ↗</a>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('compras.facturas') }}">← Lista</a>
        </div>
    </div>

    @if(in_array($carga->estado, ['en_cola', 'procesando']))
        <div class="alert alert-info py-2" wire:poll.4s="actualizar">Esta factura aún se está transcribiendo. La página se actualiza sola.</div>
    @endif
    @if($carga->estado === 'error')<div class="alert alert-danger py-2"><strong>Error en la transcripción:</strong> {{ $carga->error_mensaje }}</div>@endif
    @if($carga->estado === 'rechazada')<div class="alert alert-secondary py-2">Rechazada: {{ $carga->rechazo_motivo }}</div>@endif

    @if($carga->estado === 'aprobada' && config('gastos.activo'))
        <div class="admin-panel py-2 px-3 mb-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <strong class="small">Gasto en App Gastos:</strong>
                @if($carga->gasto_estado === 'enviado')
                    <span class="badge text-bg-success">Registrado · N° {{ $carga->gasto_id }}</span>
                @elseif($carga->gasto_estado === 'omitido')
                    <span class="badge text-bg-secondary">Omitido</span>
                @elseif($carga->gasto_estado === 'error')
                    <span class="badge text-bg-danger">Con error</span><span class="small text-danger">{{ $carga->gasto_error }}</span>
                @else
                    <span class="badge text-bg-warning">Sin registrar</span>
                @endif
                @if($carga->gasto_estado !== 'enviado')
                    <span class="ms-auto d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#gastoReintento">{{ $carga->gasto_estado === 'omitido' ? 'Ingresar ahora' : 'Datos del gasto' }}</button>
                        @if($carga->gasto_estado !== 'omitido')<button type="button" class="btn btn-sm btn-outline-secondary" wire:click="omitirGasto" wire:confirm="¿Omitir el gasto de esta factura?">Omitir</button>@endif
                    </span>
                @endif
            </div>
            @if($carga->gasto_estado !== 'enviado')
                <div id="gastoReintento" class="collapse mt-2">
                    @include('livewire.admin.compra._gasto-campos')
                    <button type="button" class="btn btn-sm btn-success mt-2" wire:click="reintentarGasto" wire:loading.attr="disabled" wire:target="reintentarGasto">Enviar gasto a App Gastos</button>
                </div>
            @endif
        </div>
    @endif

    {{-- ===== Pasos ===== --}}
    <div class="rf-steps">
        <button type="button" class="rf-step {{ $paso === 1 ? 'on' : (($cuadraNeto && $cuadraTotal && $this->rutValido) ? 'ok' : '') }}" wire:click="irAPaso(1)">
            <span class="n">1</span><span style="min-width:0"><b>Documento</b><small>{{ ($cuadraNeto && $cuadraTotal && $this->rutValido) ? 'Cuadra' : 'Revisar datos' }}</small></span>
        </button>
        <button type="button" class="rf-step {{ $paso === 2 ? 'on' : ($sinAsignar === 0 && $totalLin ? 'ok' : '') }}" wire:click="irAPaso(2)">
            <span class="n">2</span><span style="min-width:0"><b>Productos</b><small>{{ $asignadas }} de {{ $totalLin }} asignados</small></span>
        </button>
        <button type="button" class="rf-step {{ $paso === 3 ? 'on' : '' }}" wire:click="irAPaso(3)">
            <span class="n">3</span><span style="min-width:0"><b>Confirmar</b><small>Registrar compra</small></span>
        </button>
    </div>

    {{-- ================= PASO 1 ================= --}}
    @if($paso === 1)
        <div class="admin-panel py-3">
          <fieldset @disabled(!$editable)>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="rf-chip {{ $cuadraNeto ? 'ok' : 'mal' }}">{{ $cuadraNeto ? '✓' : '✕' }} Líneas {{ $cuadraNeto ? 'cuadran con el neto' : 'no cuadran con el neto (dif. ' . $clp(abs($difNeto)) . ')' }}</span>
                <span class="rf-chip {{ $cuadraTotal ? 'ok' : 'mal' }}">{{ $cuadraTotal ? '✓' : '✕' }} Neto + IVA + otros {{ $cuadraTotal ? '= total' : 'difiere del total (' . $clp(abs($difTotal)) . ')' }}</span>
                <span class="rf-chip {{ $this->rutValido ? 'ok' : 'mal' }}">{{ $this->rutValido ? '✓ RUT válido' : '✕ RUT inválido' }}</span>
                @if($this->proveedorExistente)<span class="rf-chip ok">Proveedor existente: {{ \Illuminate\Support\Str::limit(ucwords($this->proveedorExistente->titulo), 24) }}</span>
                @elseif($this->rutValido)<span class="rf-chip aviso">Proveedor nuevo (se creará)</span>@endif
                @if(count($advertencias))<span class="rf-chip aviso" style="cursor:pointer" onclick="document.getElementById('rfAdv').toggleAttribute('open')">⚠ {{ count($advertencias) }} aviso(s) de la lectura</span>@endif
            </div>
            @if(count($advertencias))
                <details id="rfAdv" class="mb-3 small" wire:ignore.self>
                    <summary class="text-muted" style="cursor:pointer">Ver avisos de la lectura</summary>
                    <ul class="mb-0 mt-1 ps-3">@foreach($advertencias as $a)<li>{{ \Illuminate\Support\Str::limit($a, 400) }}</li>@endforeach</ul>
                </details>
            @endif

            <p class="rf-sec">Proveedor y documento</p>
            @if($editable)
                <div class="row g-2 mb-2">
                    <div class="col-12 col-md-8">
                        <label class="form-label small mb-0">Elegir un proveedor ya registrado <span class="text-muted">(útil en boletas y vouchers sin RUT)</span></label>
                        <select class="form-select form-select-sm" wire:model.live="enc.proveedor_sel" data-buscar>
                            <option value="">— Escribir RUT y razón social —</option>
                            @foreach($proveedores as $p)<option value="{{ $p->id }}">{{ $p->titulo }} · {{ \App\Services\RutService::formatear((int) $p->rut, (string) $p->dv) }}</option>@endforeach
                        </select>
                    </div>
                </div>
            @endif
            <div class="row g-2 mb-3">
                <div class="col-6 col-md-3"><label class="form-label small mb-0">RUT</label><input type="text" class="form-control form-control-sm @if(!$this->rutValido) is-invalid @endif" wire:model.live.debounce.500ms="enc.rut" placeholder="12.345.678-5"></div>
                <div class="col-6 col-md-5"><label class="form-label small mb-0">Razón social</label><input type="text" class="form-control form-control-sm" wire:model.live.debounce.500ms="enc.proveedor_nombre"></div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-0">Tipo</label>
                    <select class="form-select form-select-sm" wire:model="enc.tipo_documento" data-sin-buscar>
                        @foreach(\App\Models\FacturaCarga::TIPOS_DOCUMENTO as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2"><label class="form-label small mb-0">N° documento</label><input type="number" class="form-control form-control-sm" wire:model.live.debounce.500ms="enc.numero_documento"></div>
                <div class="col-6 col-md-3"><label class="form-label small mb-0">Fecha</label><input type="date" class="form-control form-control-sm" wire:model.live.debounce.500ms="enc.fecha_documento"></div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-0">Medio de pago</label>
                    <select class="form-select form-select-sm" wire:model="enc.medio_pago" data-sin-buscar>
                        <option value="">Elegir…</option>
                        <option value="credito">Tarjeta crédito</option><option value="debito">Tarjeta débito</option>
                        <option value="efectivo">Efectivo</option><option value="transferencia">Transferencia</option>
                        <option value="cheque">Cheque</option><option value="por_pagar">Crédito proveedor</option>
                    </select>
                </div>
            </div>

            <p class="rf-sec">Totales del documento <span class="text-muted text-lowercase fw-normal">· suma de las líneas: {{ $clp($suma) }}</span></p>
            <div class="row g-2">
                <div class="col-4 col-md-2"><label class="form-label small mb-0">Neto</label><input type="number" class="form-control form-control-sm" wire:model.live.debounce.500ms="enc.neto"></div>
                <div class="col-4 col-md-2"><label class="form-label small mb-0">Exento</label><input type="number" class="form-control form-control-sm" wire:model.live.debounce.500ms="enc.exento"></div>
                <div class="col-4 col-md-2"><label class="form-label small mb-0">IVA</label><input type="number" class="form-control form-control-sm" wire:model.live.debounce.500ms="enc.iva"></div>
                <div class="col-4 col-md-2"><label class="form-label small mb-0" title="ILA, IVA anticipado, etc.">Otros imp.</label><input type="number" class="form-control form-control-sm" wire:model.live.debounce.500ms="enc.otros_impuestos"></div>
                <div class="col-4 col-md-2"><label class="form-label small mb-0">Desc. (info)</label><input type="number" class="form-control form-control-sm" wire:model.live.debounce.500ms="enc.descuento"></div>
                <div class="col-4 col-md-2"><label class="form-label small mb-0">Total</label><input type="number" class="form-control form-control-sm fw-bold" wire:model.live.debounce.500ms="enc.total"></div>
            </div>
          </fieldset>
        </div>
        <div class="rf-nav">
            <span></span>
            <button type="button" class="btn-caprixo px-4 py-1" wire:click="irAPaso(2)">Siguiente: productos →</button>
        </div>
    @endif

    {{-- ================= PASO 2 ================= --}}
    @if($paso === 2)
        <div class="row g-3">
            {{-- Lista de líneas --}}
            <div class="col-12 col-lg-4">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <p class="rf-sec mb-0">Líneas ({{ $totalLin }})</p>
                    @if($editable)<button type="button" class="btn btn-sm btn-outline-secondary py-0" wire:click="agregarLineaManual">＋ Agregar línea</button>@endif
                    @if($editable && $sinAsignar && collect($lineas)->where('sel', '')->whereNotNull('sug')->where('sug', '!=', '')->count())
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0" wire:click="usarSugerenciasFaltantes">Aceptar sugerencias</button>
                    @endif
                </div>
                <div class="rf-list">
                    @foreach($lineas as $i => $l)
                        <button type="button" class="rf-li {{ $i === $actual ? 'on' : '' }}" wire:click="seleccionar({{ $i }})" wire:key="li-{{ $l['id'] }}">
                            <span class="rf-dot {{ $l['sel'] === 'omitir' ? 'omit' : ($l['sel'] === '' ? '' : 'ok') }}"></span>
                            <span class="t"><span class="fw-semibold">{{ $l['linea'] }}. {{ $l['descripcion'] }}</span><span class="s">{{ \Illuminate\Support\Str::limit($etqSel($l), 44) }}</span></span>
                            <span class="small fw-semibold flex-shrink-0">{{ $clp($l['neto']) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Detalle de la línea --}}
            <div class="col-12 col-lg-8" style="min-width:0">
                @if($linea)
                @php $i = $actual; $l = $linea; @endphp
                <div class="admin-panel py-3" wire:key="det-{{ $l['id'] }}">
                  <fieldset @disabled(!$editable)>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <p class="rf-sec mb-0">Línea {{ $l['linea'] }} de {{ $totalLin }}</p>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary" wire:click="moverLinea(-1)" @disabled($actual === 0)>←</button>
                            <button type="button" class="btn btn-outline-secondary" wire:click="moverLinea(1)" @disabled($actual >= $totalLin - 1)>→</button>
                        </div>
                        @if($editable)<button type="button" class="btn btn-sm btn-outline-danger py-0" wire:click="eliminarLinea({{ $i }})" wire:confirm="¿Quitar esta línea?">Quitar línea</button>@endif
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-12"><label class="form-label small mb-0">Descripción en la factura</label><input type="text" class="form-control form-control-sm" wire:model.live.debounce.600ms="lineas.{{ $i }}.descripcion"></div>
                        <div class="col-4 col-md-2"><label class="form-label small mb-0">Cantidad</label><input type="number" step="0.001" min="0" class="form-control form-control-sm" wire:model.live.debounce.600ms="lineas.{{ $i }}.cantidad"></div>
                        <div class="col-4 col-md-2"><label class="form-label small mb-0">Unidad</label><input type="text" class="form-control form-control-sm" wire:model.live.debounce.600ms="lineas.{{ $i }}.unidad"></div>
                        <div class="col-4 col-md-3"><label class="form-label small mb-0">Neto línea</label><input type="number" min="0" class="form-control form-control-sm" wire:model.live.debounce.500ms="lineas.{{ $i }}.neto"></div>
                        <div class="col-6 col-md-3"><label class="form-label small mb-0">Total con IVA <span class="text-muted">(calcula el neto)</span></label><input type="number" min="0" class="form-control form-control-sm" placeholder="{{ number_format($l['neto'] * 1.19, 0, ',', '.') }}" wire:model.live.debounce.600ms="lineas.{{ $i }}.bruto"></div>
                        <div class="col-6 col-md-3"><label class="form-label small mb-0">Descuento neto</label><input type="number" min="0" class="form-control form-control-sm" wire:model.live.debounce.600ms="lineas.{{ $i }}.descuento"></div>
                        <div class="col-6 col-md-2"><label class="form-label small mb-0">Código</label><input type="text" class="form-control form-control-sm" wire:model.live.debounce.600ms="lineas.{{ $i }}.codigo"></div>
                    </div>

                    <div class="border-top pt-2">
                        <label class="form-label small mb-0 fw-semibold">Corresponde a</label>
                        <select class="form-select form-select-sm" wire:model.live="lineas.{{ $i }}.sel" data-buscar>
                            <option value="">— Elegir —</option>
                            <option value="nueva">＋ Crear materia prima nueva (con opción de reventa)</option>
                            <option value="omitir">✕ No registrar esta línea</option>
                            <optgroup label="Materias primas">@foreach($opc['mp'] as $o)<option value="mp-{{ $o['id'] }}">{{ $o['label'] }}</option>@endforeach</optgroup>
                            <optgroup label="Subproductos (productos de venta)">@foreach($opc['sp'] as $o)<option value="sp-{{ $o['id'] }}">{{ $o['label'] }}</option>@endforeach</optgroup>
                        </select>
                        @if($l['sug'] !== '' && $l['sel'] !== $l['sug'])
                            <div class="small mt-1">Sugerido ({{ $l['sug_score'] }}%): <strong>{{ \Illuminate\Support\Str::limit($opc['etq'][$l['sug']] ?? $l['sug'], 60) }}</strong>
                                @if($editable)<a href="#" wire:click.prevent="usarSugerencia({{ $i }})">usar</a>@endif</div>
                        @endif
                    </div>

                    {{-- Fila que agrupa varios productos --}}
                    @if($editable)
                        @if(empty($division) || ($division['i'] ?? -1) !== $actual)
                            <div class="mt-2 small">
                                <a href="#" wire:click.prevent="abrirDivision({{ $actual }})">¿Esta fila agrupa varios productos? Dividirla ▼</a>
                            </div>
                        @else
                            @php $rep = $this->repartoDivision(); @endphp
                            <div class="mt-3 p-2 rounded" style="background:#eef4fb;border:1px solid #c9d9ec;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <p class="rf-sec mb-1">Dividir la línea {{ $l['linea'] }} · neto a repartir {{ $clp($l['neto']) }}</p>
                                    <a href="#" class="small" wire:click.prevent="cancelarDivision">cerrar ✕</a>
                                </div>
                                <label class="form-label small mb-0">Detalle real de la compra <span class="text-muted">(pega el correo, pedido o guía; una fila por producto: «descripción × cantidad  $importe»)</span></label>
                                <textarea class="form-control form-control-sm mb-1" rows="4" wire:model.live.debounce.500ms="division.texto" placeholder="Pote redondo con sello 16 Oz x60 und × 2   $30,000"></textarea>
                                <button type="button" class="btn btn-sm btn-outline-primary mb-2" wire:click="interpretarDetalle" wire:loading.attr="disabled" wire:target="interpretarDetalle">Interpretar detalle</button>

                                @if(count($division['items']))
                                    <div class="table-responsive">
                                        <table class="table table-sm align-middle mb-1" style="font-size:.82rem">
                                            <thead><tr><th>Producto</th><th style="width:80px">Cant.</th><th style="width:80px">Unidad</th><th style="width:110px">Importe fila</th><th class="text-end" style="width:100px">Neto asignado</th><th style="width:24px"></th></tr></thead>
                                            <tbody>
                                            @foreach($division['items'] as $k => $it)
                                                <tr wire:key="div-{{ $l['id'] }}-{{ $k }}">
                                                    <td><input type="text" class="form-control form-control-sm" wire:model.live.debounce.600ms="division.items.{{ $k }}.descripcion"></td>
                                                    <td><input type="number" step="0.001" min="0" class="form-control form-control-sm" wire:model.live.debounce.600ms="division.items.{{ $k }}.cantidad"></td>
                                                    <td><input type="text" class="form-control form-control-sm" wire:model.live.debounce.600ms="division.items.{{ $k }}.unidad" placeholder="pack"></td>
                                                    <td><input type="number" min="0" class="form-control form-control-sm" wire:model.live.debounce.600ms="division.items.{{ $k }}.importe"></td>
                                                    <td class="text-end fw-semibold">{{ $clp($rep['netos'][$k] ?? 0) }}</td>
                                                    <td><a href="#" class="text-danger" wire:click.prevent="quitarItemDivision({{ $k }})">✕</a></td>
                                                </tr>
                                            @endforeach
                                            @if(($rep['resto'] ?? 0) > 0)
                                                <tr><td colspan="4" class="text-muted">Despacho / diferencia (línea aparte)</td><td class="text-end fw-semibold">{{ $clp($rep['resto']) }}</td><td></td></tr>
                                            @endif
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                                <a href="#" class="small" wire:click.prevent="agregarItemDivision">＋ Agregar producto a mano</a>

                                <div class="row g-2 mt-1">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small mb-0">Los importes del detalle están…</label>
                                        <select class="form-select form-select-sm" wire:model.live="division.incluye_iva" data-sin-buscar>
                                            <option value="1">Con IVA incluido</option>
                                            <option value="0">Sin IVA (netos)</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small mb-0">La diferencia con la factura (despacho, etc.)</label>
                                        <select class="form-select form-select-sm" wire:model.live="division.modo" data-sin-buscar>
                                            <option value="prorratear">Se reparte entre los productos</option>
                                            <option value="aparte">Queda como línea «Despacho / diferencia»</option>
                                        </select>
                                    </div>
                                </div>
                                <p class="small text-muted mt-1 mb-2">El total repartido siempre es el neto de la fila original ({{ $clp($l['neto']) }}), así la compra sigue cuadrando con la factura.</p>
                                <button type="button" class="btn btn-sm btn-success" wire:click="aplicarDivision" wire:loading.attr="disabled" @disabled(count($division['items']) < 2)>Aplicar división</button>
                            </div>
                        @endif
                    @endif

                    {{-- Alta de materia prima nueva --}}
                    @if($l['sel'] === 'nueva')
                        <div class="mt-3 p-2 rounded" style="background:#faf6e8;border:1px solid #e5dfc6;">
                            <p class="rf-sec">Nuevo ítem de inventario</p>
                            <div class="row g-2">
                                <div class="col-12 col-md-6"><label class="form-label small mb-0">Nombre</label><input type="text" class="form-control form-control-sm" wire:model.live.debounce.600ms="lineas.{{ $i }}.nueva_titulo"></div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-0">Empresa</label>
                                    <select class="form-select form-select-sm" wire:model="lineas.{{ $i }}.nueva_empresa" data-sin-buscar>@foreach($empresas as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small mb-0">Formato</label>
                                    <select class="form-select form-select-sm" wire:model="lineas.{{ $i }}.nueva_formato" data-sin-buscar>
                                        <option value="">Según la unidad</option>@foreach($formatos as $f)<option value="{{ $f }}">{{ ucfirst($f) }}</option>@endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row g-2 mt-1">
                                <div class="col-12 col-md-6">
                                    <label class="form-label small mb-0">Categoría</label>
                                    <select class="form-select form-select-sm" wire:model.live="lineas.{{ $i }}.nueva_categoria" data-sin-buscar>
                                        <option value="materia prima">Materia prima</option>
                                        <option value="subproducto">Producto (se revende)</option>
                                        <option value="insumo">Insumo (para la venta de productos terminados)</option>
                                        <option value="maquinaria">Maquinaria</option>
                                    </select>
                                </div>
                            </div>
                            <p class="small text-muted mb-0 mt-1">«Producto (se revende)» crea también el subproducto enlazado y el stock se controla junto. «Insumo» es lo que se usa para vender (cajas, bolsas, potes…).</p>

                            @if($l['nueva_categoria'] === 'subproducto')
                                <div class="row g-2 mt-1">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small mb-0">Producto al que pertenece</label>
                                        <select class="form-select form-select-sm" wire:model.live="lineas.{{ $i }}.nueva_producto" data-buscar>
                                            <option value="">— Elegir producto —</option>
                                            <option value="nuevo">＋ Crear producto nuevo (con este nombre)</option>
                                            @foreach($productos as $p)<option value="{{ $p->id }}">{{ ucwords($p->titulo) }}</option>@endforeach
                                        </select>
                                    </div>
                                    @if($l['nueva_producto'] === 'nuevo')
                                        <div class="col-12 col-md-6">
                                            <label class="form-label small mb-0">Subcategoría del producto nuevo</label>
                                            <select class="form-select form-select-sm" wire:model="lineas.{{ $i }}.nueva_subcategoria" data-buscar>
                                                <option value="">— Elegir —</option>
                                                @foreach($subcategorias as $sc)<option value="{{ $sc->id }}">{{ ucwords($sc->categoria) }} › {{ ucwords($sc->titulo) }}</option>@endforeach
                                            </select>
                                        </div>
                                    @endif
                                    <div class="col-6 col-md-3"><label class="form-label small mb-0">Precio de venta (con IVA)</label><input type="number" min="0" class="form-control form-control-sm" wire:model.live.debounce.600ms="lineas.{{ $i }}.nueva_precio_venta"></div>
                                    <div class="col-6 col-md-4"><label class="form-label small mb-0">Código de barras</label><input type="text" class="form-control form-control-sm" wire:model.live.debounce.600ms="lineas.{{ $i }}.nueva_codigo_barra" placeholder="Opcional"></div>
                                    <div class="col-12"><span class="small text-muted">El subproducto se crea inactivo y no público; lo publicas cuando esté listo.</span></div>
                                </div>
                            @endif
                        </div>
                    @endif
                  </fieldset>
                </div>

                <div class="rf-nav">
                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="irAPaso(1)">← Documento</button>
                    <div class="d-flex flex-wrap gap-2">
                        @if($sinAsignar)<button type="button" class="btn btn-sm btn-outline-secondary" wire:click="siguientePendiente">Siguiente sin asignar ({{ $sinAsignar }})</button>@endif
                        <button type="button" class="btn-caprixo px-4 py-1" wire:click="irAPaso(3)">Siguiente: confirmar →</button>
                    </div>
                </div>
                @elseif($editable)
                    <div class="admin-panel py-4 text-center">
                        <p class="fw-semibold mb-1">Este documento no tiene detalle de productos</p>
                        <p class="small text-muted">Es normal en boletas y vouchers. Registra a mano qué se compró (producto, materia prima o insumo) y se asignará al inventario.</p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <button type="button" class="btn-caprixo px-3 py-1" wire:click="agregarLineaManual">＋ Agregar línea</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="irAPaso(1)">← Documento</button>
                            @if((int) ($enc['neto'] ?? 0) > 0)<button type="button" class="btn btn-sm btn-outline-secondary" wire:click="lineaConTotal">Una línea con el neto del documento ({{ $clp($enc['neto']) }})</button>@endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ================= PASO 3 ================= --}}
    @if($paso === 3)
        <div class="admin-panel py-3">
            @if(count($errores))
                <div class="alert alert-danger py-2 small">
                    <strong>Falta resolver antes de aprobar:</strong>
                    <ul class="mb-0 ps-3">@foreach($errores as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @else
                <div class="alert alert-success py-2 small mb-3">Todo listo para registrar la compra.</div>
            @endif

            <div class="row g-3">
                <div class="col-12 col-lg-7" style="min-width:0">
                    <p class="rf-sec">Resumen de líneas</p>
                    <div class="rf-list" style="max-height:46vh">
                        @foreach($lineas as $i => $l)
                            <div class="rf-li" style="cursor:default" wire:key="res-{{ $l['id'] }}">
                                <span class="rf-dot {{ $l['sel'] === 'omitir' ? 'omit' : ($l['sel'] === '' ? '' : 'ok') }}"></span>
                                <span class="t"><span class="fw-semibold">{{ $l['linea'] }}. {{ $l['descripcion'] }}</span><span class="s">{{ \Illuminate\Support\Str::limit($etqSel($l), 70) }}</span></span>
                                <span class="small flex-shrink-0 text-end">{{ rtrim(rtrim(number_format($l['cantidad'], 3, ',', '.'), '0'), ',') }} × <strong>{{ $clp($l['neto']) }}</strong></span>
                                @if($editable)<a href="#" class="small flex-shrink-0" wire:click.prevent="irALinea({{ $i }})">editar</a>@endif
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="col-12 col-lg-5">
                    <p class="rf-sec">Documento</p>
                    <table class="table table-sm mb-2" style="font-size:.85rem">
                        <tr><td class="text-muted">Proveedor</td><td class="text-end">{{ $enc['proveedor_nombre'] }} <span class="text-muted">{{ $enc['rut'] }}</span></td></tr>
                        <tr><td class="text-muted">Documento</td><td class="text-end">{{ \App\Models\FacturaCarga::TIPOS_DOCUMENTO[$enc['tipo_documento']] ?? $enc['tipo_documento'] }} N° {{ $enc['numero_documento'] }} · {{ $enc['fecha_documento'] ? \Carbon\Carbon::parse($enc['fecha_documento'])->format('d-m-Y') : '—' }}</td></tr>
                        <tr><td class="text-muted">Neto / IVA</td><td class="text-end">{{ $clp($enc['neto']) }} / {{ $clp($enc['iva']) }}@if((int)$enc['otros_impuestos']) + {{ $clp($enc['otros_impuestos']) }}@endif</td></tr>
                        <tr><td class="fw-bold">Total</td><td class="text-end fw-bold">{{ $clp($enc['total']) }}</td></tr>
                    </table>
                    <div class="d-flex flex-wrap gap-1 mb-3">
                        <span class="rf-chip {{ $cuadraNeto ? 'ok' : 'mal' }}">{{ $cuadraNeto ? '✓' : '✕' }} Líneas = neto</span>
                        <span class="rf-chip {{ $cuadraTotal ? 'ok' : 'mal' }}">{{ $cuadraTotal ? '✓' : '✕' }} Total cuadra</span>
                        <span class="rf-chip {{ $sinAsignar ? 'aviso' : 'ok' }}">{{ $sinAsignar ? $sinAsignar . ' sin asignar' : '✓ Asignadas' }}</span>
                    </div>

                    @if($editable)
                        @include('livewire.admin.compra._gasto-panel')
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" id="conStock" wire:model="conStock">
                            <label class="form-check-label small" for="conStock">Ingresar al stock</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="actCostos" wire:model="actualizarCostos">
                            <label class="form-check-label small" for="actCostos">Actualizar costos con esta factura <span class="text-muted">(solo si es la compra más reciente)</span></label>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if($editable)
            <div class="rf-nav">
                <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="irAPaso(2)">← Productos</button>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="guardar" wire:loading.attr="disabled">Guardar</button>
                    <button type="button" class="btn-caprixo px-3 py-1" wire:click="aprobar(false)" wire:loading.attr="disabled" wire:target="aprobar">Aprobar y registrar</button>
                    <button type="button" class="btn btn-sm btn-success" wire:click="aprobar(true)" wire:loading.attr="disabled" wire:target="aprobar">Aprobar y siguiente →</button>
                </div>
            </div>

            <details class="admin-panel mt-3 py-2" wire:ignore.self>
                <summary class="rf-sec mb-0" style="cursor:pointer">Otras acciones y bitácora</summary>
                <div class="mt-2">
                    <div class="input-group input-group-sm mb-2">
                        <input type="text" class="form-control" wire:model="rechazoMotivo" placeholder="Motivo para rechazar (duplicada, ilegible, no es de la empresa…)">
                        <button type="button" class="btn btn-outline-danger" wire:click="rechazar">Rechazar factura</button>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mb-3" wire:click="reprocesar" wire:confirm="¿Volver a transcribir con la IA? Se reemplazan los datos leídos (tus cambios sin aprobar se pierden).">Reprocesar con IA</button>
                    <div class="small">
                        @forelse($logs as $g)
                            <div class="d-flex gap-2 py-1 border-bottom" wire:key="log-{{ $g->id }}">
                                <span class="text-muted flex-shrink-0">{{ $g->created_at->format('d-m H:i:s') }}</span>
                                <span class="badge flex-shrink-0 text-bg-{{ $g->nivel === 'error' ? 'danger' : ($g->nivel === 'warning' ? 'warning' : 'secondary') }}">{{ $g->evento }}</span>
                                <span style="min-width:0;word-break:break-word">{{ \Illuminate\Support\Str::limit($g->mensaje, 200) }}</span>
                            </div>
                        @empty<span class="text-muted">Sin eventos.</span>@endforelse
                        @if($carga->modelo)<p class="text-muted mt-2 mb-0">Modelo {{ $carga->modelo }} · {{ round(($carga->duracion_ms ?? 0) / 1000, 1) }} s · {{ number_format(($carga->tokens_entrada ?? 0) + ($carga->tokens_salida ?? 0), 0, ',', '.') }} tokens · {{ $carga->intentos }} intento(s)</p>@endif
                    </div>
                </div>
            </details>
        @endif
    @endif

</div>
