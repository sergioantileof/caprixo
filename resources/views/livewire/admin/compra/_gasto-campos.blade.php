@php($cat = $this->catalogosGastos)
@if(!$cat['ok'])
    <div class="alert alert-warning py-2 small mb-2">
        No se pudieron leer los catálogos de App Gastos: {{ $cat['error'] ?: 'conexión desactivada.' }}
        <button type="button" class="btn btn-sm btn-outline-secondary py-0 ms-2" wire:click="recargarCatalogosGastos">Reintentar</button>
    </div>
@else
    @php($dc = $cat['datos'])
    <div class="row g-2">
        <div class="col-12 col-md-6"><label class="form-label small mb-0">Descripción</label><input type="text" class="form-control form-control-sm" maxlength="70" wire:model="gasto.descripcion"></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-0">Tipo de gasto</label>
            <select class="form-select form-select-sm" wire:model="gasto.tipo_gasto_id"><option value="">Seleccionar…</option>@foreach($dc['tipo_gastos'] ?? [] as $o)<option value="{{ $o['id'] }}">{{ $o['descripcion'] }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-0">Categoría</label>
            <select class="form-select form-select-sm" wire:model="gasto.categoria_gasto_id"><option value="">Seleccionar…</option>@foreach($dc['categoria_gastos'] ?? [] as $o)<option value="{{ $o['id'] }}">{{ $o['descripcion'] }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-0">Medio de pago</label>
            <select class="form-select form-select-sm" wire:model="gasto.medio_pago_id"><option value="">Seleccionar…</option>@foreach($dc['medio_pagos'] ?? [] as $o)<option value="{{ $o['id'] }}">{{ $o['descripcion'] }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-0">Primer período</label><input type="month" class="form-control form-control-sm" wire:model="gasto.periodo_inicio"></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-0">Cuotas (plazo)</label><input type="number" min="1" max="120" class="form-control form-control-sm" wire:model="gasto.plazo"></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-0">Día de vencimiento</label><input type="number" min="1" max="31" class="form-control form-control-sm" wire:model="gasto.dia_vence" placeholder="Día de la factura"></div>
    </div>
    <div class="small text-muted mt-1">El proveedor se toma de la factura (se busca por nombre en App Gastos y se crea si no existe). El gasto se registra al 100 % a nombre del usuario de la integración.</div>
@endif
