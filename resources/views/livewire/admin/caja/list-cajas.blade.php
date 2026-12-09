<div>
@php
    $clp = fn ($n) => '$' . number_format((int) $n, 0, ',', '.');
    $dif = fn ($n) => ($n > 0 ? '+' : ($n < 0 ? '−' : '')) . '$' . number_format(abs((int) $n), 0, ',', '.');
    $tot = $this->totales;
@endphp
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / <span>Control de cajas</span></p>
            <h1>Control de cajas</h1>
            <p>Todas las cajas abiertas y cerradas, con su cuadratura por medio de pago.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn-outline-verde" style="text-decoration:none;" target="_blank" href="{{ route('caja.listado.pdf', $this->filtrosUrl) }}">Exportar a PDF</a>
            <a class="btn-caprixo" style="text-decoration:none;" href="{{ route('caja.listado.excel', $this->filtrosUrl) }}">Exportar a Excel</a>
        </div>
    </div>

    <div class="admin-panel mb-3">
        <div class="admin-toolbar flex-wrap">
            <input type="date" class="form-control" style="max-width:160px;" wire:model.live="desde" aria-label="Desde">
            <input type="date" class="form-control" style="max-width:160px;" wire:model.live="hasta" aria-label="Hasta">
            @if ($admin)
                <select class="form-select" style="max-width:220px;" wire:model.live="userId" aria-label="Responsable" data-buscar>
                    <option value="">Todos los responsables</option>
                    @foreach ($this->usuarios as $u)<option value="{{ $u->id }}">{{ trim($u->name . ' ' . $u->lastname) }}</option>@endforeach
                </select>
            @endif
            <select class="form-select" style="max-width:150px;" wire:model.live="estado" aria-label="Estado" data-sin-buscar>
                <option value="">Todas</option><option value="abierta">Abiertas</option><option value="cerrada">Cerradas</option>
            </select>
            <button type="button" class="btn-outline-verde" wire:click="periodo('hoy')">Hoy</button>
            <button type="button" class="btn-outline-verde" wire:click="periodo('7')">7 días</button>
            <button type="button" class="btn-outline-verde" wire:click="periodo('mes')">Mes en curso</button>
            <button type="button" class="btn-outline-verde" wire:click="periodo('anio')">Año</button>
            <button type="button" class="btn-outline-verde" wire:click="limpiar">Borrar filtros</button>
        </div>
    </div>

    <div class="row g-3 mb-3">
        @foreach ([['Cajas', $tot['cajas'], false], ['Ventas', $tot['ventas'], true], ['N° de ventas', $tot['n_ventas'], false], ['Retiros', $tot['retiros'], true], ['Faltantes', $tot['faltante'], true], ['Sobrantes', $tot['sobrante'], true]] as [$t, $v, $money])
            <div class="col-6 col-md-4 col-xl-2"><div class="admin-panel p-3 h-100"><div class="small text-muted">{{ $t }}</div><div style="font-size:1.4rem;font-weight:700;">{{ $money ? $clp($v) : number_format($v, 0, ',', '.') }}</div></div></div>
        @endforeach
    </div>

    <div class="admin-panel">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Caja</th><th>Responsable</th><th>Apertura</th><th>Cierre</th><th>Estado</th>
                        <th style="text-align:right;">Inicial</th><th style="text-align:right;">Ventas</th><th style="text-align:right;">Retiros</th>
                        <th style="text-align:right;">Diferencia</th><th>Revisión</th><th style="text-align:right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($filas as $f)
                    <tr wire:key="caja-{{ $f['folio'] }}">
                        <td class="cell-main">N° {{ $f['folio'] }}</td>
                        <td>{{ $f['responsable'] }}</td>
                        <td class="cell-sub">{{ $f['abierta_at']?->format('d-m-Y H:i') }}</td>
                        <td class="cell-sub">{{ $f['cerrada_at']?->format('d-m-Y H:i') ?? '—' }}</td>
                        <td>
                            @if ($f['estado'] === 'abierta')
                                <span class="badge-estado badge-activo">Abierta</span>
                                @if ($f['antigua'])<div class="cell-sub" style="color:#8a6d1d;">de un día anterior</div>@endif
                            @else
                                <span class="badge-estado badge-inactivo">Cerrada</span>
                            @endif
                        </td>
                        <td style="text-align:right;">{{ $clp($f['inicial']) }}</td>
                        <td style="text-align:right;"><div class="cell-main">{{ $clp($f['ventas']) }}</div><div class="cell-sub">{{ $f['n_ventas'] }} ventas</div></td>
                        <td style="text-align:right;">{{ $clp($f['retiros'] + $f['gastos']) }}</td>
                        <td style="text-align:right;">
                            @if ($f['estado'] === 'abierta') <span class="cell-sub">—</span>
                            @else
                                @php $d = $f['sobrante'] - $f['faltante']; @endphp
                                <span style="color:{{ $d < 0 ? '#9b2c2c' : ($d > 0 ? '#8a6d1d' : '#1f6b3a') }};font-weight:700;">{{ $d === 0 ? 'Cuadra' : $dif($d) }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($f['aprobada'])<span class="badge-estado badge-activo">Aprobada</span>
                            @elseif ($f['estado'] === 'cerrada')<span class="badge-estado" style="color:#8a6d1d;background:#fff4d6;">Por revisar</span>
                            @else <span class="cell-sub">—</span>@endif
                        </td>
                        <td>
                            <div class="row-actions justify-content-end">
                                <button type="button" class="btn-outline-verde px-2 py-1" style="font-size:.82rem;" wire:click="ver({{ $f['folio'] }})">Ver</button>
                                <a class="btn-outline-verde px-2 py-1" style="font-size:.82rem;text-decoration:none;" target="_blank" href="{{ route('caja.informe.pdf', $f['folio']) }}">PDF</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="text-center py-4 text-muted">No hay cajas con estos filtros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $pagina->links() }}</div>
    </div>

    {{-- ======================= MODAL: DETALLE DE UNA CAJA ======================= --}}
    <div wire:ignore.self class="modal fade admin-modal" id="modalCajaListadoDetalle" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                @php $d = $this->detalle; @endphp
                <div class="modal-header">
                    <h2 class="modal-title">Caja N° {{ $d['caja']->id ?? '' }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    @if ($d)
                        @php $c = $d['caja']; $q = $d['resumen']['cuadratura']; $t = $q['totales']; @endphp
                        <div class="row g-2 mb-3 small">
                            <div class="col-md-4"><span class="text-muted">Responsable</span><br><strong>{{ trim(($c->responsable->name ?? '') . ' ' . ($c->responsable->lastname ?? '')) }}</strong></div>
                            <div class="col-md-4"><span class="text-muted">Apertura</span><br><strong>{{ $c->abierta_at->format('d-m-Y H:i') }}</strong> · inicio {{ $clp($c->monto_inicial) }}@if ($c->nota_apertura)<br>{{ $c->nota_apertura }}@endif</div>
                            <div class="col-md-4"><span class="text-muted">Cierre</span><br>
                                @if ($c->cerrada_at)<strong>{{ $c->cerrada_at->format('d-m-Y H:i') }}</strong> por {{ trim(($c->cerradaPor->name ?? '') . ' ' . ($c->cerradaPor->lastname ?? '')) }}@else <strong>Caja abierta</strong>@endif
                                @if ($c->nota_cierre)<br>«{{ $c->nota_cierre }}»@endif
                            </div>
                        </div>

                        <h3 class="h6 fw-bold">Cuadratura por medio de pago</h3>
                        <div class="admin-table-wrap mb-3">
                            <table class="admin-table">
                                <thead><tr><th>Medio</th><th style="text-align:right;">Ventas</th><th style="text-align:right;">Esperado</th><th style="text-align:right;">Declarado</th><th style="text-align:right;">Diferencia</th><th>Resultado</th></tr></thead>
                                <tbody>
                                @foreach ($q['medios'] as $m)
                                    <tr>
                                        <td>{{ $m['etiqueta'] }}</td>
                                        <td style="text-align:right;">{{ $clp($m['ventas']) }}</td>
                                        <td style="text-align:right;">{{ $clp($m['esperado']) }}</td>
                                        <td style="text-align:right;">{{ $m['declarado'] === null ? '—' : $clp($m['declarado']) }}</td>
                                        <td style="text-align:right;">{{ $m['diferencia'] === null ? '—' : $dif($m['diferencia']) }}</td>
                                        <td>{{ ['cuadra' => 'Cuadra', 'faltante' => 'Faltante', 'sobrante' => 'Sobrante'][$m['resultado']] ?? '—' }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                                <tfoot><tr style="background:#faf6e8;" class="fw-bold">
                                    <td>Total</td><td style="text-align:right;">{{ $clp($t['ventas']) }}</td><td style="text-align:right;">{{ $clp($t['esperado']) }}</td>
                                    <td style="text-align:right;">{{ $c->estaAbierta() ? '—' : $clp($t['declarado']) }}</td>
                                    <td style="text-align:right;">{{ $c->estaAbierta() ? '—' : $dif($t['sobrante'] - $t['faltante']) }}</td>
                                    <td class="cell-sub">{{ $c->estaAbierta() ? '' : 'Faltante ' . $clp($t['faltante']) . ' · Sobrante ' . $clp($t['sobrante']) }}</td>
                                </tr></tfoot>
                            </table>
                        </div>
                        <p class="small text-muted">Efectivo esperado = inicio {{ $clp($t['inicial']) }} + ventas en efectivo + ingresos {{ $clp($t['ingresos']) }} − retiros {{ $clp($t['retiros']) }} − gastos {{ $clp($t['gastos']) }}.</p>

                        <h3 class="h6 fw-bold">Movimientos de efectivo</h3>
                        <div class="admin-table-wrap mb-3">
                            <table class="admin-table">
                                <thead><tr><th>N°</th><th>Fecha</th><th>Tipo</th><th>Motivo</th><th>Registró</th><th style="text-align:right;">Monto</th><th></th></tr></thead>
                                <tbody>
                                @forelse ($c->movimientos->sortByDesc('id') as $mv)
                                    <tr>
                                        <td>{{ $mv->id }}</td><td class="cell-sub">{{ $mv->created_at->format('d-m H:i') }}</td>
                                        <td>{{ config('caja.movimientos')[$mv->tipo] ?? $mv->tipo }}</td>
                                        <td>{{ $mv->motivo }}<div class="cell-sub">{{ $mv->detalle }}</div></td>
                                        <td class="cell-sub">{{ $mv->usuario?->name }}</td>
                                        <td style="text-align:right;">{{ $mv->tipo === 'ingreso' ? '+' : '−' }} {{ $clp($mv->monto) }}</td>
                                        <td><a href="{{ route('caja.movimiento.pdf', $mv->id) }}" target="_blank" class="btn-outline-verde px-2 py-1" style="text-decoration:none;font-size:.8rem;">PDF</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-muted">Sin movimientos.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>

                        <h3 class="h6 fw-bold">Ventas ({{ $d['ventas']->count() }})</h3>
                        <div class="admin-table-wrap mb-3" style="max-height:260px;overflow:auto;">
                            <table class="admin-table">
                                <thead><tr><th>Venta</th><th>Hora</th><th>Medio</th><th style="text-align:right;">Total</th><th>Estado</th></tr></thead>
                                <tbody>
                                @forelse ($d['ventas'] as $v)
                                    @php $anulada = (int) $v->estado_id === (int) config('caja.estado_anulado'); @endphp
                                    <tr @if ($anulada) style="opacity:.55;" @endif>
                                        <td>#{{ $v->id }}</td><td class="cell-sub">{{ \Carbon\Carbon::parse($v->created_at)->format('d-m H:i') }}</td>
                                        <td>{{ config('caja.medios')[$v->medio_pago] ?? ucfirst($v->medio_pago) }}</td>
                                        <td style="text-align:right;">{{ $clp($v->total) }}</td>
                                        <td>{{ $anulada ? 'Anulada: ' . $v->anulado_motivo : 'Cobrada' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-muted">Sin ventas.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Revisión del administrador --}}
                        @if ($c->aprobada_at)
                            <div class="alert alert-success mb-0">Cuadratura aprobada el {{ $c->aprobada_at->format('d-m-Y H:i') }} por {{ trim(($c->aprobadaPor->name ?? '') . ' ' . ($c->aprobadaPor->lastname ?? '')) }}@if ($c->nota_aprobacion): «{{ $c->nota_aprobacion }}»@endif</div>
                        @elseif (!$c->estaAbierta() && $admin)
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <input type="text" class="form-control" style="max-width:420px;" maxlength="255" wire:model="notaAprobacion" placeholder="Comentario de la revisión (opcional)">
                                <button type="button" class="btn-caprixo px-3" wire:click="aprobar" wire:confirm="¿Aprobar la cuadratura de la caja N° {{ $c->id }}?">Aprobar cuadratura</button>
                            </div>
                        @endif
                        @if (!$c->estaAbierta() && $admin)
                            <div class="d-flex flex-wrap gap-2 align-items-center mt-3 pt-3 border-top">
                                <input type="text" class="form-control" style="max-width:420px;" maxlength="255" wire:model="motivoReapertura" placeholder="Motivo de la reapertura (obligatorio)">
                                <button type="button" class="btn-outline-verde px-3" wire:click="reabrir" wire:confirm="¿Reabrir la caja N° {{ $c->id }}? Se descarta el cierre actual{{ $c->aprobada_at ? ' y su aprobación' : '' }}; al cerrarla de nuevo se genera una cuadratura nueva.">Reabrir caja</button>
                            </div>
                            <div class="small text-muted mt-1">La caja queda abierta a nombre de su responsable original, que podrá registrar ventas y volver a cerrarla. El cierre anterior queda guardado en el historial.</div>
                        @endif
                    @endif
                </div>
                <div class="modal-footer">
                    @if ($d)<a class="btn-outline-verde px-3" style="text-decoration:none;" target="_blank" href="{{ route('caja.informe.pdf', $d['caja']->id) }}">Informe PDF</a>@endif
                    <button type="button" class="btn-outline-verde px-3" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</div>
