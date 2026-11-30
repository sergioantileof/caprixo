@php
    $num = fn ($n) => number_format($n, 0, ',', '.');
    $clp = fn ($n) => '$' . number_format($n, 0, ',', '.');
    $r = $resumen;
    $ejemplo = [
        ['Amasandería',   'Materia prima', 'Harina de trigo 25 kg', 'Bolsa',   '1',  '19900', '76.123.456-K', 'Activo'],
        ['Amasandería',   'Materia prima', 'Levadura fresca',       'Paquete', '10', '8500',  '76.123.456-K', 'Activo'],
        ['Centro Market', 'Subproducto',   'Queso mantecoso',       'Kilo',    '5',  '27500', '12.345.678-5', ''],
    ];
@endphp
<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Materias primas / <span>Importar</span></p>
            <h1>Importar materias primas</h1>
            <p>Carga masiva desde un archivo Excel o CSV. El IVA, el neto y el neto por unidad se calculan automáticamente.</p>
        </div>
        <a href="{{ route('materia.prima.list') }}" class="btn-outline-verde px-3 text-decoration-none">Volver al listado</a>
    </div>

    {{-- ===== ESTRUCTURA DEL ARCHIVO ===== --}}
    <div class="admin-panel mb-3">
        <div class="admin-panel-head d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h2>1. Estructura del archivo</h2>
            <div class="d-flex gap-2">
                <button type="button" class="btn-outline-verde px-3" wire:click="descargarPlantilla('xlsx')">Descargar plantilla Excel</button>
                <button type="button" class="btn-outline-verde px-3" wire:click="descargarPlantilla('csv')">Descargar plantilla CSV</button>
            </div>
        </div>
        <p class="small px-3 mb-2" style="color:#849486;">
            La primera fila debe tener exactamente estos nombres de columna (en cualquier orden). Las columnas adicionales se ignoran.
            Máximo {{ \App\Services\MateriaPrimaImportService::MAX_FILAS }} filas y 5 MB por archivo.
        </p>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Columna</th><th>Obligatoria</th><th>Tipo</th><th>Valores permitidos / formato</th></tr></thead>
                <tbody>
                    @foreach ($columnas as $nombre => $def)
                        <tr>
                            <td class="cell-main"><code>{{ $nombre }}</code></td>
                            <td>{!! $def['obligatorio'] ? '<span class="badge-estado badge-activo">Sí</span>' : '<span class="badge-estado badge-inactivo">No</span>' !!}</td>
                            <td>{{ $def['tipo'] }}</td>
                            <td>{{ $def['detalle'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="small px-3 mt-3 mb-1 fw-bold">Ejemplo:</p>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr>@foreach (array_keys($columnas) as $nombre)<th>{{ $nombre }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($ejemplo as $fila)
                        <tr>@foreach ($fila as $celda)<td>{{ $celda }}</td>@endforeach</tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <ul class="small px-4 mt-3 mb-3" style="color:#5f7a66;">
            <li><code>cantidad</code> y <code>precio</code>: números enteros, sin decimales (ej.: 19900). El precio incluye IVA.</li>
            <li><code>proveedor_rut</code>: con o sin puntos y guion; el proveedor debe existir en el módulo Proveedores.</li>
            <li>Se rechaza una fila repetida (misma empresa, formato, proveedor y título) dentro del archivo o que ya exista en el sistema.</li>
            <li>En CSV se acepta separador <code>;</code> o <code>,</code>, en UTF-8 o ANSI.</li>
        </ul>
    </div>

    {{-- ===== SUBIR ARCHIVO ===== --}}
    <div class="admin-panel mb-3">
        <div class="admin-panel-head"><h2>2. Subir y validar</h2></div>
        <div class="p-3">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <input type="file" class="form-control @error('archivo') is-invalid @enderror" style="max-width:460px;"
                       wire:model="archivo" accept=".xlsx,.xls,.csv,.txt" wire:key="archivo-{{ $claveInput }}">
                @if ($archivo)
                    <button type="button" class="btn-outline-verde px-3" wire:click="limpiar">Quitar archivo</button>
                @endif
                <span class="small" style="color:#849486;" wire:loading wire:target="archivo">Leyendo y validando el archivo...</span>
            </div>
            @error('archivo') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
        </div>
    </div>

    {{-- ===== RESULTADO DE LA VALIDACIÓN ===== --}}
    @if ($r)
        <div class="admin-panel mb-3">
            <div class="admin-panel-head"><h2>3. Resultado de la validación</h2></div>
            <div class="p-3">
                @if ($r['fatal'])
                    @foreach ($r['fatal'] as $mensaje)
                        <div class="alert alert-danger mb-2">{{ $mensaje }}</div>
                    @endforeach
                @else
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge-estado badge-inactivo" style="font-size:.85rem;">{{ $num($r['total']) }} filas leídas</span>
                        <span class="badge-estado badge-activo" style="font-size:.85rem;">{{ $num($r['validas']) }} válidas</span>
                        <span class="badge-estado {{ $r['con_error'] ? 'badge-pendiente' : 'badge-inactivo' }}" style="font-size:.85rem;">{{ $num($r['con_error']) }} con errores</span>
                    </div>

                    @if ($r['ignoradas'])
                        <p class="small" style="color:#849486;">Columnas ignoradas: {{ implode(', ', $r['ignoradas']) }}.</p>
                    @endif

                    @if ($r['errores_total'] > 0)
                        <h3 class="h6 fw-bold mt-2">Errores encontrados</h3>
                        <div class="admin-table-wrap">
                            <table class="admin-table">
                                <thead><tr><th style="width:90px;">Fila</th><th style="width:160px;">Columna</th><th>Problema</th></tr></thead>
                                <tbody>
                                    @foreach ($r['errores'] as $e)
                                        <tr>
                                            <td class="cell-main">{{ $e['fila'] }}</td>
                                            <td><code>{{ $e['campo'] }}</code></td>
                                            <td>{{ $e['mensaje'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if ($r['errores_total'] > count($r['errores']))
                            <p class="small mt-2" style="color:#849486;">Mostrando los primeros {{ count($r['errores']) }} de {{ $num($r['errores_total']) }} errores. Corrige estos y vuelve a subir el archivo.</p>
                        @endif
                    @endif

                    @if ($r['validas'] > 0)
                        <h3 class="h6 fw-bold mt-4">Vista previa de las filas válidas @if ($r['validas'] > 10)(primeras 10)@endif</h3>
                        <div class="admin-table-wrap">
                            <table class="admin-table">
                                <thead><tr>
                                    <th>Fila</th><th>Empresa</th><th>Categoría</th><th>Título</th><th>Formato</th>
                                    <th style="text-align:right;">Cant.</th><th style="text-align:right;">Precio</th>
                                    <th style="text-align:right;">Neto</th><th style="text-align:right;">IVA</th><th style="text-align:right;">Neto unidad</th>
                                </tr></thead>
                                <tbody>
                                    @foreach ($r['vista_previa'] as $f)
                                        <tr>
                                            <td>{{ $f['fila'] }}</td>
                                            <td>{{ \App\Models\MateriaPrima::EMPRESAS[$f['empresa']] ?? $f['empresa'] }}</td>
                                            <td>{{ \App\Models\MateriaPrima::CATEGORIAS[$f['categoria']] ?? $f['categoria'] }}</td>
                                            <td class="cell-main">{{ $f['titulo'] }}</td>
                                            <td>{{ \App\Models\MateriaPrima::FORMATOS[$f['formato']] ?? $f['formato'] }}</td>
                                            <td style="text-align:right;">{{ $num($f['cantidad']) }}</td>
                                            <td style="text-align:right;">{{ $clp($f['precio']) }}</td>
                                            <td style="text-align:right;">{{ $clp($f['neto']) }}</td>
                                            <td style="text-align:right;">{{ $clp($f['iva']) }}</td>
                                            <td style="text-align:right;">${{ number_format($f['neto_unidad'], 2, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    {{-- ===== IMPORTAR ===== --}}
                    <div class="d-flex flex-wrap align-items-center gap-3 mt-4">
                        @if ($r['con_error'] > 0 && $r['validas'] > 0)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="omitirErrores" wire:model.live="omitirErrores">
                                <label class="form-check-label small" for="omitirErrores">Omitir las {{ $num($r['con_error']) }} filas con error e importar solo las válidas</label>
                            </div>
                        @endif
                        <button type="button" class="btn-caprixo px-4" wire:click="importar" wire:loading.attr="disabled" wire:target="importar"
                                @disabled($r['validas'] === 0 || ($r['con_error'] > 0 && !$omitirErrores))>
                            <span wire:loading.remove wire:target="importar">Importar {{ $num($r['validas']) }} materias primas</span>
                            <span wire:loading wire:target="importar">Importando...</span>
                        </button>
                        @if ($r['con_error'] > 0 && !$omitirErrores)
                            <span class="small" style="color:#8f1f1f;">Corrige el archivo o marca la opción para omitir las filas con error.</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
