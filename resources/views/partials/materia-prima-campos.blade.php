{{--
  Campos compartidos por "Crear" y por el modal "Editar".
  Requiere: $form (MateriaPrimaForm) y $proveedores.

  Cálculo reactivo en el navegador con Alpine (sin viajes al servidor):
  lee $wire.form.precio / $wire.form.cantidad, que wire:model actualiza en cada tecleo.
  El servidor vuelve a calcular todo al guardar (MateriaPrima::calcular).
--}}
<div
    x-data="{
        iva: {{ \App\Models\MateriaPrima::IVA }},
        get precio()    { return parseInt($wire.form.precio) || 0 },
        get cantidad()  { return parseInt($wire.form.cantidad) || 0 },
        get neto()      { return Math.round(this.precio / (1 + this.iva)) },
        get ivaMonto()  { return this.precio - this.neto },
        get netoUnidad(){ return this.cantidad > 0 ? Math.round(this.neto / this.cantidad * 100) / 100 : 0 },
        fmt(n) { return '$' + Number(n).toLocaleString('es-CL') },
        fmt2(n) { return '$' + Number(n).toLocaleString('es-CL', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) },
    }"
>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label" for="mp_empresa">Empresa *</label>
            <select class="form-select" id="mp_empresa" wire:model="form.empresa">
                <option value="">Elegir...</option>
                @foreach (\App\Models\MateriaPrima::EMPRESAS as $valor => $etiqueta)
                    <option value="{{ $valor }}">{{ $etiqueta }}</option>
                @endforeach
            </select>
            @error('form.empresa') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-4">
            <label class="form-label" for="mp_categoria">Categoría *</label>
            <select class="form-select" id="mp_categoria" wire:model="form.categoria">
                <option value="">Elegir...</option>
                @foreach (\App\Models\MateriaPrima::CATEGORIAS as $valor => $etiqueta)
                    <option value="{{ $valor }}">{{ $etiqueta }}</option>
                @endforeach
            </select>
            @error('form.categoria') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-4">
            <label class="form-label" for="mp_estado">Estado *</label>
            <select class="form-select" id="mp_estado" wire:model="form.estado_id">
                <option value="">Elegir...</option>
                @foreach (\App\Models\MateriaPrima::ESTADOS as $valor => $etiqueta)
                    <option value="{{ $valor }}">{{ $etiqueta }}</option>
                @endforeach
            </select>
            @error('form.estado_id') <span class="text-danger">{{ $message }}</span> @enderror
        </div>

        <div class="col-12">
            <label class="form-label" for="mp_titulo">Título *</label>
            <input type="text" class="form-control" id="mp_titulo" maxlength="150" wire:model="form.titulo"
                placeholder="Ej: Harina sin polvos de hornear 25 kg">
            @error('form.titulo') <span class="text-danger">{{ $message }}</span> @enderror
        </div>

        <div class="col-md-6">
            <label class="form-label" for="mp_proveedor">Proveedor *</label>
            <select class="form-select" id="mp_proveedor" wire:model="form.proveedor_id">
                <option value="">Elegir...</option>
                @foreach ($proveedores as $proveedor)
                    <option value="{{ $proveedor->id }}">{{ $proveedor->titulo }}{{ $proveedor->activo ? '' : ' (inactivo)' }}</option>
                @endforeach
            </select>
            @error('form.proveedor_id') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-3">
            <label class="form-label" for="mp_formato">Formato *</label>
            <select class="form-select" id="mp_formato" wire:model="form.formato">
                <option value="">Elegir...</option>
                @foreach (\App\Models\MateriaPrima::FORMATOS as $valor => $etiqueta)
                    <option value="{{ $valor }}">{{ $etiqueta }}</option>
                @endforeach
            </select>
            @error('form.formato') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-3">
            <label class="form-label" for="mp_cantidad">Cantidad *</label>
            <input type="number" class="form-control" id="mp_cantidad" min="1" step="1" wire:model="form.cantidad">
            @error('form.cantidad') <span class="text-danger">{{ $message }}</span> @enderror
        </div>

        <div class="col-md-3">
            <label class="form-label" for="mp_precio">Precio (IVA incl.) *</label>
            <div class="input-group">
                <span class="input-group-text">$</span>
                <input type="number" class="form-control" id="mp_precio" min="0" step="1" wire:model="form.precio">
            </div>
            @error('form.precio') <span class="text-danger">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-3">
            <label class="form-label">Neto</label>
            <input type="text" class="form-control" readonly tabindex="-1" style="background:var(--crema-2);" :value="fmt(neto)">
        </div>
        <div class="col-md-3">
            <label class="form-label">IVA (19%)</label>
            <input type="text" class="form-control" readonly tabindex="-1" style="background:var(--crema-2);" :value="fmt(ivaMonto)">
        </div>
        <div class="col-md-3">
            <label class="form-label">Neto por unidad</label>
            <input type="text" class="form-control" readonly tabindex="-1" style="background:var(--crema-2);" :value="fmt2(netoUnidad)">
        </div>
    </div>
</div>
