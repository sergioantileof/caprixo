<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Ventas / <span>Modificar pedido</span></p>
            <h1>Modificar pedido</h1>
            <p>Corrige el medio de pago, los productos y los descuentos de un pedido ya registrado. Se actualizan el pedido, sus productos y el pago.</p>
        </div>
    </div>

@if(!$pedidoId)
    <div class="admin-panel">
        <div class="admin-toolbar">
            <div class="admin-toolbar-search">
                <input type="search" class="form-control" wire:model.live.debounce.300ms="buscar" placeholder="N° de pedido, folio de boleta o nombre del cliente...">
            </div>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>N°</th><th>Fecha</th><th>Cliente</th><th>Medio</th><th>Estado</th><th>Folio</th><th class="text-end">Total</th><th></th></tr></thead>
                <tbody>
                @forelse($this->resultadosPedidos as $r)
                    <tr wire:key="r{{ $r->id }}">
                        <td class="cell-main">{{ $r->id }}</td>
                        <td class="cell-sub">{{ \Carbon\Carbon::parse($r->created_at)->format('d-m-Y H:i') }}</td>
                        <td>{{ trim(($r->name ?? '') . ' ' . ($r->lastname ?? '')) ?: '—' }}</td>
                        <td>{{ ucfirst($r->medio_pago) }}</td>
                        <td><span class="badge-estado">{{ $r->estado }}</span></td>
                        <td>{{ $r->documento_folio ?: '—' }}</td>
                        <td class="text-end cell-main">${{ number_format($r->total, 0, ',', '.') }}</td>
                        <td class="text-end"><button class="btn-caprixo btn-sm" wire:click="elegir({{ $r->id }})">Modificar</button></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Sin resultados.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="mb-3"><button class="btn-outline-verde btn-sm" wire:click="volver">← Buscar otro pedido</button></div>

    @if($bloqueo)
        <div class="alert alert-danger">{{ $bloqueo }}</div>
    @endif
    @foreach($avisos as $a)
        <div class="alert alert-warning">{{ $a }}</div>
    @endforeach

    <fieldset @disabled($bloqueo)>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="admin-panel">
                <h5 class="mb-3">Pedido N° {{ $pedidoId }} — productos</h5>

                <div class="position-relative mb-3">
                    <input type="search" class="form-control" wire:model.live.debounce.250ms="buscarProducto" placeholder="Agregar producto: nombre o código de barra...">
                    @if($this->productos->count())
                        <div class="list-group position-absolute w-100 shadow" style="z-index:20;max-height:260px;overflow:auto;">
                            @foreach($this->productos as $pr)
                                <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between" wire:click="agregarProducto({{ $pr->id }})" wire:key="pr{{ $pr->id }}">
                                    <span>{{ ucwords($pr->titulo . ' ' . $pr->subtitulo) }}</span><span>${{ number_format($pr->precio, 0, ',', '.') }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Producto</th><th style="width:120px">Precio</th><th style="width:90px">Cant.</th><th style="width:120px">Desc. $</th><th class="text-end">Total</th><th></th></tr></thead>
                        <tbody>
                        @foreach($lineas as $i => $l)
                            <tr wire:key="l{{ $i }}-{{ $l['subproducto_id'] }}">
                                <td class="cell-main">{{ $l['nombre'] }}@if(empty($l['id'])) <span class="badge bg-success">nuevo</span>@endif</td>
                                <td><input type="number" min="0" class="form-control form-control-sm" wire:model.live.debounce.400ms="lineas.{{ $i }}.precio"></td>
                                <td><input type="number" min="1" class="form-control form-control-sm" wire:model.live.debounce.400ms="lineas.{{ $i }}.cantidad"></td>
                                <td><input type="number" min="0" class="form-control form-control-sm" wire:model.live.debounce.400ms="lineas.{{ $i }}.descuento"></td>
                                <td class="text-end cell-main">${{ number_format($this->calculo['lineas'][$i]['total'] ?? 0, 0, ',', '.') }}</td>
                                <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger" wire:click="quitar({{ $i }})" wire:confirm="¿Quitar este producto del pedido?">✕</button></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @error('lineas.*.cantidad')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            @if($this->historial->count())
            <div class="admin-panel mt-3">
                <h6>Modificaciones anteriores</h6>
                @foreach($this->historial as $h)
                    @php($a = json_decode($h->antes, true)['encabezado'] ?? []) @php($d = json_decode($h->despues, true)['encabezado'] ?? [])
                    <div class="border-bottom py-2 small" wire:key="h{{ $h->id }}">
                        <strong>{{ \Carbon\Carbon::parse($h->created_at)->format('d-m-Y H:i') }}</strong> · {{ trim(($h->name ?? '') . ' ' . ($h->lastname ?? '')) }}
                        — {{ $h->motivo }}<br>
                        Total ${{ number_format($a['total'] ?? 0, 0, ',', '.') }} → ${{ number_format($d['total'] ?? 0, 0, ',', '.') }}
                        · Medio {{ $a['medio_pago'] ?? '' }} → {{ $d['medio_pago'] ?? '' }}
                    </div>
                @endforeach
            </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="admin-panel">
                <h5 class="mb-3">Resumen</h5>
                <dl class="row mb-2">
                    <dt class="col-7 fw-normal">Cantidad</dt><dd class="col-5 text-end">{{ $this->calculo['cantidad'] }}</dd>
                    <dt class="col-7 fw-normal">Subtotal</dt><dd class="col-5 text-end">${{ number_format($this->calculo['subtotal'], 0, ',', '.') }}</dd>
                    <dt class="col-7 fw-normal">Descuento</dt><dd class="col-5 text-end">-${{ number_format($this->calculo['descuento'], 0, ',', '.') }}</dd>
                    <dt class="col-7">Total</dt><dd class="col-5 text-end fw-bold fs-5">${{ number_format($this->calculo['total'], 0, ',', '.') }}</dd>
                </dl>

                <label class="form-label small mb-1">Cuadrar a un total (descuento automático)</label>
                <input type="text" inputmode="numeric" class="form-control mb-1" wire:model.live.debounce.500ms="totalDeseado" placeholder="Ej: 4700">
                @if($this->calculo['error'])<div class="text-danger small mb-2">{{ $this->calculo['error'] }}</div>
                @elseif($this->calculo['extra'] > 0)<div class="text-success small mb-2">Se aplica un descuento adicional de ${{ number_format($this->calculo['extra'], 0, ',', '.') }}, repartido entre las líneas.</div>
                @else<div class="text-muted small mb-2">Déjalo vacío para no ajustar.</div>@endif

                <label class="form-label small mb-1">Medio de pago</label>
                <select class="form-select mb-2" wire:model="medio">
                    @foreach($medios as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>

                <label class="form-label small mb-1">Tipo de entrega</label>
                <select class="form-select mb-2" wire:model="entrega">
                    @foreach($entregas as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>

                <div class="row g-2 mb-2">
                    <div class="col-5">
                        <label class="form-label small mb-1">Documento</label>
                        <select class="form-select" wire:model="docTipo"><option value="">—</option><option value="boleta">Boleta</option><option value="factura">Factura</option></select>
                    </div>
                    <div class="col-7">
                        <label class="form-label small mb-1">Folio</label>
                        <input type="text" class="form-control" wire:model="docFolio" maxlength="30">
                    </div>
                </div>

                <label class="form-label small mb-1">Motivo de la modificación *</label>
                <textarea class="form-control mb-1" rows="2" wire:model="motivo" maxlength="255" placeholder="Ej: cliente pagó con débito, no efectivo"></textarea>
                @error('motivo')<div class="text-danger small mb-1">{{ $message }}</div>@enderror

                <button class="btn-caprixo w-100 mt-2" wire:click="guardar" wire:loading.attr="disabled" wire:confirm="¿Guardar los cambios en el pedido, sus productos y el pago?" @disabled($bloqueo || $this->calculo['error'])>Guardar cambios</button>
            </div>
        </div>
    </div>
    </fieldset>
@endif
</div>
