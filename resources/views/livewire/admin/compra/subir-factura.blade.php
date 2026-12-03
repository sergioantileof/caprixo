<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Compras / <span>Subir factura</span></p>
            <h1>Subir facturas de proveedor</h1>
            <p>Sube la imagen o el PDF, o toma una foto con el celular. La IA transcribe la factura y tú la revisas antes de registrarla.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('compras.facturas') }}">Ver pre-cargadas</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="admin-panel">
                <div class="row g-3">
                    <div class="col-12 col-sm-6">
                        <label class="d-block text-center p-4 rounded border border-2" style="border-style:dashed !important; cursor:pointer; background:#faf6e8;">
                            <div class="fw-bold mb-1" style="color:var(--verde-oscuro);">Tomar foto</div>
                            <div class="small text-muted">Abre la cámara del celular</div>
                            <input type="file" class="d-none" accept="image/*" capture="environment" wire:model="foto">
                        </label>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="d-block text-center p-4 rounded border border-2" style="border-style:dashed !important; cursor:pointer; background:#faf6e8;">
                            <div class="fw-bold mb-1" style="color:var(--verde-oscuro);">Elegir archivos</div>
                            <div class="small text-muted">JPG, PNG, WEBP o PDF · varios a la vez (máx. {{ config('facturas.max_por_lote') }})</div>
                            <input type="file" class="d-none" accept="image/jpeg,image/png,image/webp,application/pdf" multiple wire:model="archivos">
                        </label>
                    </div>
                </div>

                <div wire:loading wire:target="archivos,foto" class="small text-muted mt-3">Cargando archivos…</div>
                @error('foto') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                @error('archivos.*') <div class="text-danger small mt-2">{{ $message }}</div> @enderror

                @if($foto || count($archivos))
                    <div class="mt-3">
                        <p class="small text-uppercase fw-bold mb-2" style="color:var(--dorado); letter-spacing:.05em;">Listos para subir</p>
                        <ul class="list-group">
                            @if($foto)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="text-truncate">Foto: {{ $foto->getClientOriginalName() }}</span>
                                    <button type="button" class="btn btn-sm btn-outline-danger ms-2" wire:click="$set('foto', null)">Quitar</button>
                                </li>
                            @endif
                            @foreach($archivos as $i => $a)
                                <li class="list-group-item d-flex justify-content-between align-items-center" wire:key="arc-{{ $i }}">
                                    <span class="text-truncate">{{ $a->getClientOriginalName() }} <span class="text-muted small">({{ round($a->getSize() / 1024) }} KB)</span></span>
                                    <button type="button" class="btn btn-sm btn-outline-danger ms-2" wire:click="quitar({{ $i }})">Quitar</button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-3 d-grid d-sm-flex justify-content-sm-end">
                    <button type="button" class="btn-caprixo px-4 py-2" wire:click="subir" wire:loading.attr="disabled" wire:target="subir,archivos,foto">
                        <span wire:loading.remove wire:target="subir">Subir y transcribir</span>
                        <span wire:loading wire:target="subir">Subiendo…</span>
                    </button>
                </div>
            </div>

            @if(count($resultados))
                <div class="admin-panel mt-3">
                    <p class="small text-uppercase fw-bold mb-2" style="color:var(--dorado); letter-spacing:.05em;">Resultado</p>
                    <ul class="list-group">
                        @foreach($resultados as $r)
                            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span class="text-truncate" style="max-width:100%;">{{ $r['nombre'] }}</span>
                                <span class="small {{ $r['estado'] === 'ok' ? 'text-success' : ($r['estado'] === 'duplicada' ? 'text-warning' : 'text-danger') }}">{{ $r['mensaje'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-3"><a class="btn btn-outline-secondary" href="{{ route('compras.facturas') }}">Ir a seguir el proceso</a></div>
                </div>
            @endif
        </div>

        <div class="col-12 col-lg-5">
            <div class="admin-panel">
                <p class="small text-uppercase fw-bold mb-2" style="color:var(--dorado); letter-spacing:.05em;">Cómo funciona</p>
                <ol class="small mb-0 ps-3" style="line-height:1.7;">
                    <li>Subes la foto o el PDF de la factura (puedes subir un lote completo).</li>
                    <li>Queda <strong>en cola</strong> y la IA la transcribe en segundo plano.</li>
                    <li>Pasa a <strong>por revisar</strong>: compruebas proveedor, totales y asignas cada línea a un subproducto o materia prima.</li>
                    <li>Al <strong>aprobar</strong> se registra la compra (y el proveedor, si es nuevo).</li>
                </ol>
                <hr>
                <p class="small text-muted mb-0">Consejos: foto de frente y con buena luz, el documento completo dentro del encuadre y sin sombras. Facturas largas: una foto por factura.</p>
            </div>
        </div>
    </div>
</div>
