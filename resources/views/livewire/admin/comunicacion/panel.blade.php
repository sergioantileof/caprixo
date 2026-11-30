<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / <span>Comunicaciones</span></p>
            <h1>Panel de comunicaciones</h1>
            <p>Enviados, entregados y leídos por email (Brevo) y WhatsApp (Meta).</p>
        </div>
        <a class="btn-outline-verde" style="text-decoration:none;" href="{{ route('comunicaciones.exportar', ['desde' => $desde, 'hasta' => $hasta, 'canal' => $canal]) }}">Exportar a Excel</a>
    </div>
    @include('livewire.admin.comunicacion._menu')

    <div class="admin-panel mb-3">
        <div class="admin-toolbar flex-wrap">
            <input type="date" class="form-control" style="max-width:160px;" wire:model.live="desde" aria-label="Desde">
            <input type="date" class="form-control" style="max-width:160px;" wire:model.live="hasta" aria-label="Hasta">
            <select class="form-select" style="max-width:160px;" wire:model.live="canal" aria-label="Canal">
                <option value="">Todos los canales</option><option value="email">Email</option><option value="whatsapp">WhatsApp</option>
            </select>
            <button type="button" class="btn-outline-verde" wire:click="periodo('hoy')">Hoy</button>
            <button type="button" class="btn-outline-verde" wire:click="periodo('7')">7 días</button>
            <button type="button" class="btn-outline-verde" wire:click="periodo('mes')">Mes en curso</button>
            <button type="button" class="btn-outline-verde" wire:click="periodo('anio')">Año</button>
        </div>
    </div>

    @php $t = $this->totales; $base = max($t['enviados'], 1); @endphp
    <div class="row g-3 mb-3">
        @foreach ([
            ['Enviados', $t['enviados'], null],
            ['Entregados', $t['entregados'], round($t['entregados'] / $base * 100, 1)],
            ['Leídos', $t['leidos'], round($t['leidos'] / $base * 100, 1)],
            ['Fallidos / rebotados', $t['fallidos'], round($t['fallidos'] / max($t['total'], 1) * 100, 1)],
            ['Cancelados (sin permiso o dato)', $t['cancelados'], null],
        ] as [$titulo, $valor, $pct])
            <div class="col-6 col-lg">
                <div class="admin-panel p-3 h-100">
                    <div class="small text-muted">{{ $titulo }}</div>
                    <div style="font-size:1.8rem;font-weight:700;line-height:1.2;">{{ number_format($valor, 0, ',', '.') }}</div>
                    @if ($pct !== null)<div class="small text-muted">{{ number_format($pct, 1, ',', '.') }}%</div>@endif
                </div>
            </div>
        @endforeach
    </div>
    <p class="small text-muted">El «leído» de email depende de que el cliente cargue imágenes (Apple Mail y otros lo pre-cargan): úsalo como referencia, no como cifra exacta.</p>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="admin-panel p-3">
                <h2 class="h6">Evolución diaria</h2>
                <div wire:ignore style="height:300px;"><canvas id="graficoCom" role="img" aria-label="Enviados, entregados y leídos por día"></canvas></div>
                <div id="datosGraficoCom" data-grafico="{{ json_encode($this->grafico) }}" wire:key="g-{{ md5(json_encode($this->grafico)) }}" hidden></div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="admin-panel p-3">
                <h2 class="h6">Por canal</h2>
                <table class="admin-table">
                    <thead><tr><th>Canal</th><th>Env.</th><th>Entr.</th><th>Leíd.</th></tr></thead>
                    <tbody>
                    @forelse ($this->metricas['resumen'] as $c => $r)
                        <tr><td>{{ $c === 'email' ? 'Email' : 'WhatsApp' }}</td><td>{{ $r['enviados'] }}</td><td>{{ $r['entregados'] }}</td><td>{{ $r['leidos'] }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">Sin envíos en el periodo.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-12">
            <div class="admin-panel p-3">
                <h2 class="h6">Plantillas más usadas</h2>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Plantilla</th><th>Canal</th><th>Registrados</th><th>Entregados</th><th>Leídos</th></tr></thead>
                        <tbody>
                        @forelse ($this->metricas['plantillas'] as $p)
                            <tr><td>{{ $p['plantilla'] }}</td><td>{{ $p['canal'] === 'email' ? 'Email' : 'WhatsApp' }}</td><td>{{ $p['total'] }}</td><td>{{ $p['entregados'] }}</td><td>{{ $p['leidos'] }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">Sin datos.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('js')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
        <script>
            (function () {
                let chart = null, ultimo = null;
                function dibujar() {
                    const holder = document.getElementById('datosGraficoCom');
                    const canvas = document.getElementById('graficoCom');
                    if (!holder || !canvas || !window.Chart) return;
                    if (holder.dataset.grafico === ultimo && chart) return;
                    ultimo = holder.dataset.grafico;
                    const d = JSON.parse(ultimo);
                    if (chart) chart.destroy();
                    chart = new Chart(canvas, {
                        type: 'line',
                        data: { labels: d.labels, datasets: [
                            { label: 'Enviados', data: d.enviados, borderColor: '#2f6fab', backgroundColor: '#2f6fab', tension: .25 },
                            { label: 'Entregados', data: d.entregados, borderColor: '#2e8b57', backgroundColor: '#2e8b57', tension: .25 },
                            { label: 'Leídos', data: d.leidos, borderColor: '#d98a1f', backgroundColor: '#d98a1f', tension: .25 },
                        ]},
                        options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                                   scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
                    });
                }
                document.addEventListener('DOMContentLoaded', dibujar);
                // Cada vez que Livewire vuelve a pintar el contenedor de datos (cambia el filtro) se redibuja
                document.addEventListener('livewire:init', () => {
                    Livewire.hook('commit', ({ succeed }) => succeed(() => queueMicrotask(dibujar)));
                });
                document.addEventListener('livewire:navigated', dibujar);
            })();
        </script>
    @endpush
</div>
