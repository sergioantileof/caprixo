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

    <div class="row g-3" x-data="subidaFacturas()">
        <div class="col-12 col-lg-7">
            <div class="admin-panel">
                <div class="row g-3">
                    <div class="col-12 col-sm-6">
                        <label class="d-block text-center p-4 rounded border border-2 position-relative" style="border-style:dashed !important; cursor:pointer; background:#faf6e8;">
                            <div class="fw-bold mb-1" style="color:var(--verde-oscuro);">Tomar foto</div>
                            <div class="small text-muted">Abre la cámara del celular</div>
                            <input type="file" accept="image/*" capture="environment" @change="elegir($event)" style="position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;font-size:0">
                        </label>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="d-block text-center p-4 rounded border border-2 position-relative" style="border-style:dashed !important; cursor:pointer; background:#faf6e8;">
                            <div class="fw-bold mb-1" style="color:var(--verde-oscuro);">Elegir archivos</div>
                            <div class="small text-muted">JPG, PNG, WEBP o PDF · varios a la vez (máx. {{ config('facturas.max_por_lote') }})</div>
                            <input type="file" accept="image/*,application/pdf" multiple @change="elegir($event)" style="position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;font-size:0">
                        </label>
                    </div>
                </div>

                <div x-show="cargando" x-cloak class="mt-3">
                    <div class="small text-muted mb-1" x-text="estado"></div>
                    <div class="progress" style="height:6px"><div class="progress-bar" :style="`width:${progreso}%`"></div></div>
                </div>
                <template x-for="e in errores" :key="e">
                    <div class="text-danger small mt-2" x-text="e"></div>
                </template>
                @error('subida') <div class="text-danger small mt-2">{{ $message }}</div> @enderror

                @if(count($pendientes))
                    <div class="mt-3">
                        <p class="small text-uppercase fw-bold mb-2" style="color:var(--dorado); letter-spacing:.05em;">Listos para subir ({{ count($pendientes) }})</p>
                        <ul class="list-group">
                            @foreach($pendientes as $i => $a)
                                <li class="list-group-item d-flex justify-content-between align-items-center" wire:key="arc-{{ $i }}">
                                    <span class="text-truncate">{{ $a->getClientOriginalName() }} <span class="text-muted small">({{ round($a->getSize() / 1024) }} KB)</span></span>
                                    <button type="button" class="btn btn-sm btn-outline-danger ms-2" wire:click="quitar({{ $i }})">Quitar</button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-3 d-grid d-sm-flex justify-content-sm-end">
                    <button type="button" class="btn-caprixo px-4 py-2" wire:click="subir" wire:loading.attr="disabled" wire:target="subir" :disabled="cargando">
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

@assets
<script>
    // Reduce la foto en el celular antes de subirla (una foto de 8 MB pasa a ~1 MB) y la sube de a una.
    window.subidaFacturas = function () {
        const MAX_LADO = {{ (int) config('facturas.max_lado', 2200) }};

        async function reducir(f) {
            if (!f.type || !f.type.startsWith('image/')) return f;
            try {
                const bmp = await createImageBitmap(f, { imageOrientation: 'from-image' });
                const k = Math.min(1, MAX_LADO / Math.max(bmp.width, bmp.height));
                if (k === 1 && f.size < 1500000 && f.type === 'image/jpeg') { bmp.close && bmp.close(); return f; }
                const c = document.createElement('canvas');
                c.width = Math.round(bmp.width * k); c.height = Math.round(bmp.height * k);
                c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
                bmp.close && bmp.close();
                const blob = await new Promise(ok => c.toBlob(ok, 'image/jpeg', 0.88));
                if (!blob) return f;
                return new File([blob], (f.name || 'factura').replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
            } catch (e) { return f; }   // formato que el navegador no puede leer: se sube tal cual
        }

        return {
            cargando: false, estado: '', progreso: 0, errores: [],
            async elegir(ev) {
                const archivos = Array.from(ev.target.files || []);
                ev.target.value = '';
                if (!archivos.length) return;
                this.cargando = true; this.errores = [];
                for (let n = 0; n < archivos.length; n++) {
                    const orig = archivos[n];
                    this.estado = `Preparando ${n + 1} de ${archivos.length}: ${orig.name}`; this.progreso = 0;
                    const f = await reducir(orig);
                    this.estado = `Subiendo ${n + 1} de ${archivos.length}: ${orig.name} (${Math.round(f.size / 1024)} KB)`;
                    try {
                        await new Promise((ok, ko) => this.$wire.$upload('subida', f, ok, ko, e => { this.progreso = (e && e.detail && e.detail.progress) || e || 0; }));
                        await this.$wire.agregarSubida();
                    } catch (err) {
                        this.errores.push(`No se pudo subir «${orig.name}». ` + (f.size > 2000000 ? 'El servidor rechazó el tamaño: revisa upload_max_filesize y client_max_body_size.' : 'Revisa tu conexión e intenta de nuevo.'));
                    }
                }
                this.cargando = false; this.estado = '';
            },
        };
    }
</script>
@endassets
</div>
