<div>
@php
    $clp = fn ($n) => '$' . number_format((int) $n, 0, ',', '.');
    $dif = fn ($n) => ($n > 0 ? '+' : ($n < 0 ? '−' : '')) . '$' . number_format(abs((int) $n), 0, ',', '.');
    $caja = $this->caja;
    $turno = $this->turno;
    $user = auth()->user();
    $c = $turno['cuadratura'] ?? null;
    $efectivo = $c['medios']['efectivo']['esperado'] ?? 0;
@endphp

{{-- Avisos con enlace al PDF --}}
@if ($ultimaCajaCerradaId)
    <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3" role="status">
        <span>Caja N° {{ $ultimaCajaCerradaId }} cerrada correctamente.</span>
        <a class="btn-outline-verde px-3 py-1" style="text-decoration:none;" target="_blank" href="{{ route('caja.informe.pdf', $ultimaCajaCerradaId) }}">Descargar informe de cierre (PDF)</a>
    </div>
@endif

@if (!$caja)
    {{-- ======================= SIN CAJA ABIERTA ======================= --}}
    <div class="admin-panel p-4 mb-3" style="max-width:640px;">
        <h2 class="h5 fw-bold mb-1" style="color:var(--verde-oscuro);">Abrir caja</h2>
        <p class="mb-3" style="color:#849486;">Para registrar ventas debes abrir tu caja. Quedarás como responsable: <strong>{{ trim($user->name . ' ' . $user->lastname) }}</strong>.</p>
        <form wire:submit="abrir" novalidate>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="cj_inicial">Efectivo con el que inicia la caja *</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" min="0" step="1" inputmode="numeric" class="form-control @error('montoInicial') is-invalid @enderror" id="cj_inicial" wire:model="montoInicial" placeholder="0" autofocus>
                    </div>
                    @error('montoInicial') <span class="text-danger small">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-12">
                    <label class="form-label" for="cj_nota_ap">Observación (opcional)</label>
                    <input type="text" class="form-control" id="cj_nota_ap" maxlength="255" wire:model="notaApertura" placeholder="Ej: monedas en cajón, fondo entregado por el dueño">
                </div>
            </div>
            <button type="submit" class="btn-caprixo px-4 mt-3" wire:loading.attr="disabled">Abrir caja</button>
        </form>
    </div>
@else
    {{-- ======================= CAJA ABIERTA ======================= --}}
    @php
        $antigua = $caja->abierta_at->toDateString() < now()->toDateString();
    @endphp
    <div class="admin-panel p-3 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <strong style="color:var(--verde-oscuro);font-size:1.05rem;">Caja N° {{ $caja->id }}</strong>
                    <span class="badge-estado badge-activo">Abierta</span>
                    @if ($antigua)<span class="badge-estado" style="color:#8a6d1d;background:#fff4d6;">Abierta desde un día anterior: ciérrala</span>@endif
                </div>
                <div class="small" style="color:#849486;">Responsable {{ trim($user->name . ' ' . $user->lastname) }} · desde {{ $caja->abierta_at->format('d-m-Y H:i') }} · inicio {{ $clp($caja->monto_inicial) }}</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn-outline-verde px-3" wire:click="nuevoMovimiento('retiro')">Retirar efectivo</button>
                <button type="button" class="btn-outline-verde px-3" wire:click="nuevoMovimiento('ingreso')">Ingreso / gasto</button>
                <button type="button" class="btn-outline-verde px-3" wire:click="verDetalle">Ventas y movimientos</button>
                <button type="button" class="btn-caprixo px-3" wire:click="abrirCierre">Cerrar caja</button>
            </div>
        </div>

        <div class="row g-2 mt-2">
            <div class="col-6 col-md-3 col-xl">
                <div class="p-2 rounded" style="background:#f6f1de;"><div class="small text-muted">Efectivo en caja</div><strong style="font-size:1.15rem;">{{ $clp($efectivo) }}</strong><div class="small text-muted">inicial + ventas ± movimientos</div></div>
            </div>
            <div class="col-6 col-md-3 col-xl">
                <div class="p-2 rounded" style="background:#f6f1de;"><div class="small text-muted">Efectivo ingresado</div><strong style="font-size:1.15rem;">{{ $clp($c['medios']['efectivo']['ventas'] ?? 0) }}</strong><div class="small text-muted">cobrado en ventas</div></div>
            </div>
            <div class="col-6 col-md-3 col-xl">
                <div class="p-2 rounded" style="background:#f6f1de;"><div class="small text-muted">Ventas del turno ({{ $turno['n_ventas'] }})</div><strong style="font-size:1.15rem;">{{ $clp($c['totales']['ventas']) }}</strong></div>
            </div>
            @foreach ($c['medios'] as $clave => $m)
                @continue($clave === 'efectivo')
                <div class="col-6 col-md-3 col-xl">
                    <div class="p-2 rounded" style="background:#f6f1de;"><div class="small text-muted">{{ $m['etiqueta'] }}</div><strong>{{ $clp($m['ventas']) }}</strong></div>
                </div>
            @endforeach
            <div class="col-6 col-md-3 col-xl">
                <div class="p-2 rounded" style="background:#f6f1de;"><div class="small text-muted">Retiros y gastos</div><strong>{{ $clp($c['totales']['retiros'] + $c['totales']['gastos']) }}</strong></div>
            </div>
        </div>

        @if ($ultimoMovimientoId)
            <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 mb-0 py-2" role="status">
                <span>Movimiento N° {{ $ultimoMovimientoId }} registrado.</span>
                <a class="btn-outline-verde px-3 py-1" style="text-decoration:none;" target="_blank" href="{{ route('caja.movimiento.pdf', $ultimoMovimientoId) }}">Imprimir comprobante (PDF)</a>
            </div>
        @endif
    </div>

@endif

    {{-- Los modales se dibujan siempre (aunque no haya caja) para que Bootstrap pueda cerrarlos sin dejar el fondo gris --}}
    {{-- ======================= MODAL: RETIRO / INGRESO / GASTO ======================= --}}
    <div wire:ignore.self class="modal fade admin-modal" id="modalCajaMovimiento" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">{{ config('caja.movimientos')[$movTipo] ?? 'Movimiento' }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form wire:submit="guardarMovimiento" novalidate>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="mv_tipo">Tipo</label>
                                <select class="form-select" id="mv_tipo" wire:model.live="movTipo" data-sin-buscar>
                                    @foreach (config('caja.movimientos') as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="mv_monto">Monto *</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" min="1" step="1" inputmode="numeric" class="form-control @error('movMonto') is-invalid @enderror" id="mv_monto" wire:model="movMonto">
                                </div>
                                @if ($movTipo !== 'ingreso')<div class="form-text">Efectivo disponible en caja: <strong>{{ $clp($efectivo) }}</strong></div>@endif
                                @error('movMonto') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="mv_motivo">Motivo *</label>
                                <input type="text" class="form-control @error('movMotivo') is-invalid @enderror" id="mv_motivo" maxlength="120" list="mv_motivos" wire:model="movMotivo">
                                <datalist id="mv_motivos">@foreach (config('caja.motivos_retiro') as $mo)<option value="{{ $mo }}">@endforeach</datalist>
                                @error('movMotivo') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="mv_detalle">Detalle (opcional)</label>
                                <input type="text" class="form-control" id="mv_detalle" maxlength="255" wire:model="movDetalle" placeholder="Ej: depósito Banco Estado, factura 1234">
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-caprixo px-4" wire:loading.attr="disabled">Registrar y generar comprobante</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- ======================= MODAL: VENTAS Y MOVIMIENTOS DEL TURNO ======================= --}}
    <div wire:ignore.self class="modal fade admin-modal" id="modalCajaDetalle" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">Caja N° {{ $caja?->id }}: ventas y movimientos</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    @if ($anularId)
                        <div class="alert alert-warning">
                            <strong>Anular venta N° {{ $anularId }}</strong>: dejará de contar en la cuadratura.
                            <input type="text" class="form-control mt-2 @error('anularMotivo') is-invalid @enderror" maxlength="200" wire:model="anularMotivo" placeholder="Motivo de la anulación *">
                            @error('anularMotivo') <span class="text-danger small">{{ $message }}</span> @enderror
                            <div class="d-flex gap-2 mt-2">
                                <button type="button" class="btn-caprixo px-3" wire:click="anularVenta" wire:loading.attr="disabled">Confirmar anulación</button>
                                <button type="button" class="btn-outline-verde px-3" wire:click="cancelarAnular">Volver</button>
                            </div>
                        </div>
                    @endif

                    <h3 class="h6 fw-bold">Movimientos de efectivo</h3>
                    <div class="admin-table-wrap mb-4">
                        <table class="admin-table">
                            <thead><tr><th>N°</th><th>Hora</th><th>Tipo</th><th>Motivo</th><th style="text-align:right;">Monto</th><th></th></tr></thead>
                            <tbody>
                            @forelse ($this->detalle['movimientos'] as $mv)
                                <tr wire:key="mv-{{ $mv->id }}">
                                    <td>{{ $mv->id }}</td><td>{{ $mv->created_at->format('H:i') }}</td>
                                    <td>{{ config('caja.movimientos')[$mv->tipo] ?? $mv->tipo }}</td>
                                    <td>{{ $mv->motivo }}<div class="cell-sub">{{ $mv->detalle }}</div></td>
                                    <td style="text-align:right;">{{ $mv->tipo === 'ingreso' ? '+' : '−' }} {{ $clp($mv->monto) }}</td>
                                    <td><a href="{{ route('caja.movimiento.pdf', $mv->id) }}" target="_blank" class="btn-outline-verde px-2 py-1" style="text-decoration:none;font-size:.8rem;">PDF</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-muted">Sin movimientos.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                    <h3 class="h6 fw-bold">Ventas del turno</h3>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Venta</th><th>Hora</th><th>Cliente</th><th>Medio</th><th>Prod.</th><th style="text-align:right;">Total</th><th>Estado</th><th></th></tr></thead>
                            <tbody>
                            @forelse ($this->detalle['ventas'] as $v)
                                @php $anulada = (int) $v->estado_id === (int) config('caja.estado_anulado'); @endphp
                                <tr wire:key="vt-{{ $v->id }}" @if ($anulada) style="opacity:.55;" @endif>
                                    <td>#{{ $v->id }}</td>
                                    <td>{{ \Carbon\Carbon::parse($v->created_at)->format('H:i') }}</td>
                                    <td class="cell-sub">{{ trim(($v->name ?? '') . ' ' . ($v->lastname ?? '')) ?: '—' }}</td>
                                    <td>{{ config('caja.medios')[$v->medio_pago] ?? ucfirst($v->medio_pago) }}</td>
                                    <td>{{ $v->cantidad }}</td>
                                    <td style="text-align:right;">{{ $clp($v->total) }}</td>
                                    <td>@if ($anulada)<span class="badge-estado" style="color:#9b2c2c;background:#fde2e2;">Anulada</span><div class="cell-sub">{{ $v->anulado_motivo }}</div>@else<span class="badge-estado badge-activo">Cobrada</span>@endif</td>
                                    <td>@unless ($anulada)<button type="button" class="btn-outline-verde px-2 py-1" style="font-size:.8rem;" wire:click="pedirAnular({{ $v->id }})">Anular</button>@endunless</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-muted">Aún no hay ventas en esta caja.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ======================= MODAL: CIERRE Y CUADRATURA ======================= --}}
    <div wire:ignore.self class="modal fade admin-modal" id="modalCajaCierre" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">Cerrar caja N° {{ $caja?->id }}: cuadratura por medio de pago</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    @php
                        $q = $this->cuadre['cuadratura'] ?? null;
                        $hayDif = $q && ($q['totales']['faltante'] > 0 || $q['totales']['sobrante'] > 0);
                    @endphp
                    <p class="small" style="color:#849486;">
                        Cuenta el dinero y declara lo que tienes por cada medio de pago: el <strong>efectivo</strong> contado en la gaveta, y para débito, crédito y transferencia
                        el total que muestra el cierre del terminal (o el voucher) y los abonos confirmados en el banco.
                    </p>
                    {{-- Conteo de billetes y monedas --}}
                    <div class="mb-3 p-3" style="background:#faf6e8;border-radius:12px;">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <strong>Conteo de billetes y monedas (efectivo)</strong>
                            <span class="small" style="color:#849486;">Ingresa la cantidad de cada denominación: el efectivo declarado se calcula solo.</span>
                        </div>
                        <div class="admin-table-wrap">
                            <table class="admin-table mb-2">
                                <thead><tr><th>Denominación</th><th style="width:180px;">Cantidad</th><th style="text-align:right;width:180px;">Subtotal</th></tr></thead>
                                <tbody>
                                @foreach (config('caja.denominaciones', []) as $den)
                                    @php $cant = max(0, (int) ($conteo[$den['valor']] ?? 0)); @endphp
                                    <tr wire:key="den-{{ $den['valor'] }}">
                                        <td><strong>{{ $den['tipo'] }} {{ $clp($den['valor']) }}</strong></td>
                                        <td>
                                            <input type="number" min="0" step="1" inputmode="numeric" class="form-control form-control-sm @error('conteo.' . $den['valor']) is-invalid @enderror" wire:model.live.debounce.250ms="conteo.{{ $den['valor'] }}" aria-label="Cantidad de {{ strtolower($den['tipo']) }}s de {{ $den['valor'] }}" placeholder="0">
                                        </td>
                                        <td style="text-align:right;">{{ $clp($cant * $den['valor']) }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                                <tfoot>
                                    <tr style="background:#f3edd3;">
                                        <td class="fw-bold" colspan="2">Total contado
                                            @if ($this->conteoUsado)<button type="button" class="btn btn-link btn-sm p-0 ms-2" wire:click="limpiarConteo">Limpiar conteo</button>@endif
                                        </td>
                                        <td class="fw-bold" style="text-align:right;">{{ $clp($this->conteoTotal) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Medio de pago</th><th style="text-align:right;">Esperado</th><th style="width:210px;">Declarado (contado) *</th><th style="text-align:right;">Diferencia</th><th>Resultado</th></tr></thead>
                            <tbody>
                            @foreach (($q['medios'] ?? []) as $clave => $m)
                                <tr wire:key="cd-{{ $clave }}">
                                    <td>
                                        <strong>{{ $m['etiqueta'] }}</strong>
                                        @if ($clave === 'efectivo')
                                            <div class="cell-sub">inicio {{ $clp($m['inicial']) }} + ventas {{ $clp($m['ventas']) }} + ingresos {{ $clp($m['ingresos']) }} − retiros {{ $clp($m['retiros']) }} − gastos {{ $clp($m['gastos']) }}</div>
                                        @else
                                            <div class="cell-sub">ventas del turno</div>
                                        @endif
                                    </td>
                                    <td style="text-align:right;">{{ $clp($m['esperado']) }}</td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">$</span>
                                            <input type="number" min="0" step="1" inputmode="numeric" class="form-control @error('declarado.' . $clave) is-invalid @enderror" wire:model.live.debounce.300ms="declarado.{{ $clave }}" @readonly($clave === 'efectivo' && $this->conteoUsado) aria-label="Declarado {{ $m['etiqueta'] }}">
                                        </div>
                                        @error('declarado.' . $clave) <span class="text-danger small">{{ $message }}</span> @enderror
                                    </td>
                                    <td style="text-align:right;">{{ $m['diferencia'] === null ? '—' : $dif($m['diferencia']) }}</td>
                                    <td>
                                        @if ($m['resultado'] === 'cuadra')<span class="badge-estado badge-activo">Cuadra</span>
                                        @elseif ($m['resultado'] === 'faltante')<span class="badge-estado" style="color:#9b2c2c;background:#fde2e2;">Faltante</span>
                                        @elseif ($m['resultado'] === 'sobrante')<span class="badge-estado" style="color:#8a6d1d;background:#fff4d6;">Sobrante</span>
                                        @else <span class="cell-sub">Sin declarar</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot>
                                <tr style="background:#faf6e8;">
                                    <td class="fw-bold">Total</td>
                                    <td style="text-align:right;" class="fw-bold">{{ $clp($q['totales']['esperado'] ?? 0) }}</td>
                                    <td class="fw-bold">{{ ($q['completo'] ?? false) ? $clp($q['totales']['declarado']) : '—' }}</td>
                                    <td style="text-align:right;" class="fw-bold">{{ ($q['completo'] ?? false) ? $dif($q['totales']['diferencia']) : '—' }}</td>
                                    <td class="cell-sub">@if ($q['completo'] ?? false) Faltante {{ $clp($q['totales']['faltante']) }} · Sobrante {{ $clp($q['totales']['sobrante']) }} @endif</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    @if ($hayDif)
                        <div class="alert alert-warning mt-3 mb-2">
                            Hay diferencias: se registrarán como <strong>faltante {{ $clp($q['totales']['faltante']) }}</strong> y <strong>sobrante {{ $clp($q['totales']['sobrante']) }}</strong>. Explica el motivo para poder cerrar.
                        </div>
                    @endif
                    <div class="mb-2">
                        <label class="form-label" for="cj_nota_cierre">Observación del cierre {{ $hayDif ? '*' : '(opcional)' }}</label>
                        <textarea id="cj_nota_cierre" rows="2" maxlength="500" class="form-control" wire:model.live.debounce.400ms="notaCierre" placeholder="Ej: faltaron $2.000 por vuelto mal dado"></textarea>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input @error('acepto') is-invalid @enderror" type="checkbox" id="cj_acepto" wire:model.live="acepto">
                        <label class="form-check-label" for="cj_acepto">Acepto esta cuadratura y cierro la caja. No se podrán registrar más ventas en ella.</label>
                        @error('acepto') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Seguir vendiendo</button>
                        <button type="button" class="btn-caprixo px-4" wire:click="cerrar" wire:loading.attr="disabled" @disabled(!($q['completo'] ?? false) || !$acepto)>Aceptar cuadratura y cerrar caja</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
