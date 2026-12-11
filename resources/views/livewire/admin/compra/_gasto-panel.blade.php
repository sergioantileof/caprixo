@if(config('gastos.activo'))
    <div class="border rounded p-2 mb-2" style="background:#fbf9ef;">
        <div class="fw-semibold small mb-1">Gasto en App Gastos</div>
        <div class="d-flex flex-wrap gap-3 mb-1">
            <div class="form-check"><input class="form-check-input" type="radio" id="gastoIngresar" value="ingresar" wire:model.live="gasto.accion"><label class="form-check-label small" for="gastoIngresar">Ingresar el gasto</label></div>
            <div class="form-check"><input class="form-check-input" type="radio" id="gastoOmitir" value="omitir" wire:model.live="gasto.accion"><label class="form-check-label small" for="gastoOmitir">Omitir (no registrar gasto)</label></div>
        </div>
        @if(($gasto['accion'] ?? '') === 'ingresar')
            @include('livewire.admin.compra._gasto-campos')
        @endif
    </div>
@endif
