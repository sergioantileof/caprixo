@php
    $calculo = $this->calculo;
    $resumen = $calculo['resumen'];
    $clp = fn ($n) => '$' . number_format($n, 0, ',', '.');
    // Muestra centavos solo cuando el valor no es entero ($0,80 · $4,21 · $1.250)
    $clpd = fn ($n, $max = 2) => '$' . (abs($n - round($n)) < 0.5 * 10 ** -$max ? number_format($n, 0, ',', '.') : preg_replace('/(,\d{2}\d*?)0+$/', '$1', number_format($n, $max, ',', '.')));
@endphp
<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / <a href="{{ route('recetas.list') }}" style="color:inherit;">Recetas</a> / <span>{{ $recetaId ? 'Editar' : 'Nueva' }}</span></p>
            <h1>{{ $recetaId ? 'Editar receta' : 'Nueva receta' }}</h1>
            <p>Define los ingredientes, el paso a paso y los costos: el precio de venta se calcula solo.</p>
        </div>
        <a href="{{ route('recetas.list') }}" class="btn-outline-verde text-decoration-none">← Volver al listado</a>
    </div>

    <form wire:submit.prevent="guardarReceta">

        {{-- ===== 1. DATOS GENERALES ===== --}}
        <div class="admin-panel p-4 mb-4">
            <h2 class="h6 fw-bold mb-3" style="color:var(--verde-oscuro);">1. Datos de la receta</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="rc_titulo">Nombre de la receta *</label>
                    <input type="text" class="form-control" id="rc_titulo" maxlength="150" wire:model="form.titulo" placeholder="Ej: Empanada de pino al horno">
                    @error('form.titulo') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="rc_categoria">Categoría *</label>
                    <select class="form-select" data-buscar id="rc_categoria" wire:model="form.categoria">
                        <option value="">Elegir...</option>
                        @foreach (\App\Models\Receta::CATEGORIAS as $valor => $etiqueta)
                            <option value="{{ $valor }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    @error('form.categoria') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="rc_estado">Estado *</label>
                    <select class="form-select" id="rc_estado" wire:model="form.estado_id">
                        @foreach (\App\Models\Receta::ESTADOS as $valor => $etiqueta)
                            <option value="{{ $valor }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    @error('form.estado_id') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-12">
                    <label class="form-label" for="rc_descripcion">Descripción</label>
                    <textarea class="form-control" id="rc_descripcion" rows="2" maxlength="2000" wire:model="form.descripcion" placeholder="Notas generales, variantes, conservación..."></textarea>
                    @error('form.descripcion') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="rc_rendimiento">Rendimiento *</label>
                    <input type="number" class="form-control" id="rc_rendimiento" min="1" step="1" wire:model.live.debounce.400ms="form.rendimiento">
                    @error('form.rendimiento') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="rc_unidad_rend">Se mide en *</label>
                    <select class="form-select" id="rc_unidad_rend" wire:model="form.unidad_rendimiento">
                        @foreach (\App\Models\Receta::UNIDADES_RENDIMIENTO as $u)
                            <option value="{{ $u }}">{{ ucfirst($u) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="rc_t_prep">Preparación (min)</label>
                    <input type="number" class="form-control" id="rc_t_prep" min="0" step="1" wire:model="form.tiempo_preparacion">
                    @error('form.tiempo_preparacion') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="rc_t_coc">Cocción (min)</label>
                    <input type="number" class="form-control" id="rc_t_coc" min="0" step="1" wire:model="form.tiempo_coccion">
                    @error('form.tiempo_coccion') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        {{-- ===== 2. INGREDIENTES ===== --}}
        <div class="admin-panel p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0" style="color:var(--verde-oscuro);">2. Ingredientes (materias primas)</h2>
                <button type="button" class="btn-outline-verde px-3" wire:click="agregarIngrediente">+ Agregar ingrediente</button>
            </div>
            @error('form.ingredientes') <p class="text-danger">{{ $message }}</p> @enderror

            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="min-width:280px;">Materia prima</th>
                            <th style="width:130px;">Cantidad</th>
                            <th style="width:130px;">Unidad</th>
                            <th style="text-align:right;">Costo unitario neto</th>
                            <th style="text-align:right;">Costo</th>
                            <th style="width:50px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($form->ingredientes as $i => $ing)
                            @php $linea = $calculo['lineas'][$i] ?? ['unidades' => [], 'costo_unitario' => 0, 'costo' => 0, 'formato' => null]; @endphp
                            <tr wire:key="ing-{{ $ing['uid'] }}">
                                <td>
                                    <select class="form-select" data-buscar wire:model.live="form.ingredientes.{{ $i }}.materia_prima_id" aria-label="Materia prima">
                                        <option value="">Elegir...</option>
                                        @foreach ($this->materias as $m)
                                            <option value="{{ $m->id }}">{{ $m->titulo }} ({{ $m->formato }})</option>
                                        @endforeach
                                    </select>
                                    @error("form.ingredientes.$i.materia_prima_id") <span class="text-danger">{{ $message }}</span> @enderror
                                </td>
                                <td>
                                    <input type="number" class="form-control" min="0" step="any" wire:model.live.debounce.400ms="form.ingredientes.{{ $i }}.cantidad" aria-label="Cantidad">
                                    @error("form.ingredientes.$i.cantidad") <span class="text-danger">{{ $message }}</span> @enderror
                                </td>
                                <td>
                                    <select class="form-select" wire:model.live="form.ingredientes.{{ $i }}.unidad" @disabled(empty($linea['unidades'])) aria-label="Unidad">
                                        @foreach ($linea['unidades'] as $valor => $etiqueta)
                                            <option value="{{ $valor }}">{{ $etiqueta }}</option>
                                        @endforeach
                                    </select>
                                    @error("form.ingredientes.$i.unidad") <span class="text-danger">{{ $message }}</span> @enderror
                                </td>
                                <td style="text-align:right;">
                                    @if ($linea['formato'])
                                        {{ $clpd($linea['costo_unitario'], 4) }} <span class="cell-sub">/ {{ $linea['formato'] }}</span>
                                    @else
                                        --
                                    @endif
                                </td>
                                <td style="text-align:right;" class="cell-main">{{ $clpd($linea['costo']) }}</td>
                                <td>
                                    <button type="button" class="icon-btn delete" wire:click="quitarIngrediente({{ $i }})" aria-label="Quitar ingrediente">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M3 6h18" /><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" /><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" style="text-align:right;" class="fw-bold">Costo de ingredientes (neto)</td>
                            <td style="text-align:right;" class="cell-main">{{ $clp($resumen['costo_ingredientes']) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="small mb-0 mt-2" style="color:#849486;">El costo unitario es el neto (sin IVA) de la materia prima dividido por la cantidad comprada. El costo de la línea es la cantidad ingresada × el costo unitario; la unidad es solo referencial.</p>
        </div>

        {{-- ===== 3. COSTOS Y PRECIO ===== --}}
        <div class="admin-panel p-4 mb-4">
            <h2 class="h6 fw-bold mb-3" style="color:var(--verde-oscuro);">3. Costos y precio de venta</h2>
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="rc_costos_fijos">Costos fijos de la preparación ($) *</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" id="rc_costos_fijos" min="0" step="1" wire:model.live.debounce.400ms="form.costos_fijos">
                            </div>
                            <div class="form-text">Parte de luz, gas, arriendo, sueldos, etc. asignada a esta receta.</div>
                            @error('form.costos_fijos') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="rc_margen">Margen de ganancia (%) *</label>
                            <input type="number" class="form-control" id="rc_margen" min="0" step="0.01" wire:model.live.debounce.400ms="form.margen_porcentaje">
                            <div class="form-text">Sobre el costo total.</div>
                            @error('form.margen_porcentaje') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="rc_comision">Recaudación con tarjetas (%) *</label>
                            <input type="number" class="form-control" id="rc_comision" min="0" max="50" step="0.01" wire:model.live.debounce.400ms="form.comision_porcentaje">
                            <div class="form-text">Comisión sobre el precio de venta.</div>
                            @error('form.comision_porcentaje') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    @php
                        $u = $resumen['por_unidad'];
                        $nombreUnidad = rtrim(mb_strtolower($form->unidad_rendimiento), 's') ?: 'unidad';
                        $filas = [
                            // [etiqueta, clave, signo, negrita]
                            ['Ingredientes', 'costo_ingredientes', '', false],
                            ['Costos fijos', 'costos_fijos', '+', false],
                            ['Costo total', 'costo_total', '', true],
                            ['Margen de ganancia (' . (float) $form->margen_porcentaje . '%)', 'margen_monto', '+', false],
                            ['Comisión tarjetas (' . (float) $form->comision_porcentaje . '%)', 'comision_monto', '+', false],
                            ['Precio de venta neto', 'precio_neto', '', true],
                            ['IVA (' . (int) round(config('recetas.iva') * 100) . '%)', 'iva', '+', false],
                        ];
                    @endphp
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Desglose</th>
                                    <th style="text-align:right;">Receta completa<br><span class="cell-sub">({{ (int) $resumen['rendimiento'] }} {{ mb_strtolower($form->unidad_rendimiento) }})</span></th>
                                    <th style="text-align:right;">Por {{ $nombreUnidad }}<br><span class="cell-sub">÷ {{ (int) $resumen['rendimiento'] }}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($filas as [$etiqueta, $clave, $signo, $negrita])
                                    <tr @if ($negrita) style="background:#faf6e8;" @endif>
                                        <td class="{{ $negrita ? 'fw-bold' : '' }}">{{ $etiqueta }}</td>
                                        <td style="text-align:right;" class="{{ $negrita ? 'fw-bold' : '' }}">{{ $signo ? $signo . ' ' : '' }}{{ $clp($resumen[$clave]) }}</td>
                                        <td style="text-align:right;" class="{{ $negrita ? 'fw-bold' : '' }}">{{ $signo ? $signo . ' ' : '' }}{{ $clpd($u[$clave]) }}</td>
                                    </tr>
                                @endforeach
                                <tr style="background:var(--crema-2);">
                                    <td class="fw-bold" style="color:var(--verde-oscuro);">Precio de venta con IVA</td>
                                    <td style="text-align:right;color:var(--rojo);font-size:1.1rem;" class="fw-bold">{{ $clp($resumen['precio_venta']) }}</td>
                                    <td style="text-align:right;color:var(--rojo);font-size:1.1rem;" class="fw-bold">{{ $clpd($u['precio_venta']) }}</td>
                                </tr>
                                <tr>
                                    <td>Utilidad neta estimada</td>
                                    <td style="text-align:right;">{{ $clp($resumen['utilidad']) }}</td>
                                    <td style="text-align:right;">{{ $clpd($u['utilidad']) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="small mt-2 mb-0" style="color:#849486;">
                        Cada monto por {{ $nombreUnidad }} es el de la receta completa dividido por el rendimiento declarado ({{ (int) $resumen['rendimiento'] }}).
                        Precio de venta sugerido por {{ $nombreUnidad }} (redondeado a pesos): <strong style="color:var(--rojo);">{{ $clp($resumen['precio_venta_unidad']) }}</strong>
                        · neto {{ $clp($resumen['precio_neto_unidad']) }}.
                    </p>
                </div>
            </div>
        </div>

        {{-- ===== 4. PASO A PASO ===== --}}
        <div class="admin-panel p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0" style="color:var(--verde-oscuro);">4. Paso a paso de la preparación</h2>
                <button type="button" class="btn-outline-verde px-3" wire:click="agregarPaso">+ Agregar paso</button>
            </div>

            @forelse ($form->pasos as $i => $paso)
                <div class="d-flex gap-2 mb-3" wire:key="paso-{{ $paso['uid'] }}">
                    <span style="width:32px;height:32px;border-radius:50%;background:var(--verde);color:var(--crema);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;flex:none;margin-top:4px;">{{ $i + 1 }}</span>
                    <div class="flex-grow-1">
                        <textarea class="form-control" rows="2" maxlength="1000" wire:model="form.pasos.{{ $i }}.descripcion" placeholder="Describe este paso..." aria-label="Paso {{ $i + 1 }}"></textarea>
                        @error("form.pasos.$i.descripcion") <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="d-flex flex-column gap-1">
                        <button type="button" class="icon-btn edit" wire:click="moverPaso({{ $i }}, -1)" @disabled($i === 0) aria-label="Subir paso">▲</button>
                        <button type="button" class="icon-btn edit" wire:click="moverPaso({{ $i }}, 1)" @disabled($i === count($form->pasos) - 1) aria-label="Bajar paso">▼</button>
                        <button type="button" class="icon-btn delete" wire:click="quitarPaso({{ $i }})" aria-label="Quitar paso">✕</button>
                    </div>
                </div>
            @empty
                <p class="mb-0" style="color:#849486;">Aún no hay pasos. Agrega el primero con «+ Agregar paso» (es opcional).</p>
            @endforelse
        </div>

        <div class="d-flex gap-2 justify-content-end">
            <a href="{{ route('recetas.list') }}" class="btn-outline-verde px-4 text-decoration-none">Cancelar</a>
            <button type="submit" class="btn-caprixo px-4" wire:loading.attr="disabled" wire:target="guardarReceta">
                {{ $recetaId ? 'Guardar cambios' : 'Guardar receta' }}
            </button>
        </div>
    </form>
</div>
