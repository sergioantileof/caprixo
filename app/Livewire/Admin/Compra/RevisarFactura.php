<?php

namespace App\Livewire\Admin\Compra;

use App\Models\FacturaCarga;
use App\Models\FacturaCargaItem;
use App\Models\MateriaPrima;
use App\Models\Proveedor;
use App\Services\Facturas\DetalleLineaService;
use App\Services\Facturas\FacturaAprobacionService;
use App\Services\Facturas\FacturaCargaService;
use App\Services\Facturas\Normalizador;
use App\Services\Gastos\GastoFacturaService;
use App\Services\Gastos\GastosClient;
use App\Services\RutService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

/** Revisión de una factura transcrita: se corrige, se asigna cada línea y se aprueba para crear la compra. */
class RevisarFactura extends Component
{
    public FacturaCarga $carga;

    /** @var array<string,mixed> */
    public array $enc = [];
    /** @var array<int,array<string,mixed>> */
    public array $lineas = [];

    /** Paso del asistente: 1 documento, 2 productos, 3 confirmar. */
    public int $paso = 1;
    /** Línea que se está editando en el paso 2. */
    public int $actual = 0;

    /** Panel "dividir línea": ['i'=>int,'texto'=>string,'items'=>[],'incluye_iva'=>bool,'modo'=>'prorratear'|'aparte'] */
    public array $division = [];

    /** Gasto en App Gastos: accion (ingresar|omitir), tipo_gasto_id, categoria_gasto_id, medio_pago_id, plazo, dia_vence, periodo_inicio, descripcion. */
    public array $gasto = [];

    public bool $conStock = true;
    public bool $actualizarCostos = false;
    public string $rechazoMotivo = '';
    /** @var array<int,string> */
    public array $errores = [];

    public function mount(FacturaCarga $carga): void
    {
        $this->carga = $carga;
        $this->cargarDesdeModelo();
        $this->gasto = array_merge(GastoFacturaService::datosPorDefecto(), array_filter((array) $carga->gasto_datos, fn ($v) => $v !== null && $v !== ''));
        $this->gasto['descripcion'] = $this->gasto['descripcion'] ?: GastoFacturaService::descripcion($carga);
        $this->gasto['periodo_inicio'] = $this->gasto['periodo_inicio'] ?: ($carga->fecha_documento?->format('Y-m') ?? now()->format('Y-m'));
    }

    /** Catálogos de App Gastos para los selectores (con el motivo si no se pudieron leer). */
    #[Computed]
    public function catalogosGastos(): array
    {
        if (!config('gastos.activo')) {
            return ['ok' => false, 'desactivado' => true, 'error' => '', 'datos' => []];
        }
        try {
            return ['ok' => true, 'error' => '', 'datos' => GastosClient::catalogos()];
        } catch (DomainException $e) {
            return ['ok' => false, 'error' => $e->getMessage(), 'datos' => []];
        }
    }

    public function recargarCatalogosGastos(): void
    {
        try {
            GastosClient::catalogos(true);
        } catch (DomainException $e) {
            // el error se muestra al volver a calcular catalogosGastos
        }
        unset($this->catalogosGastos);
    }

    /** Reintenta enviar el gasto de una factura ya aprobada (no duplica: App Gastos reconoce la referencia). */
    public function reintentarGasto(): void
    {
        $c = $this->carga->refresh();
        if ($c->estado !== FacturaCarga::APROBADA) {
            return;
        }
        [$ok, $msg] = GastoFacturaService::registrar($c, $this->gasto);
        $this->carga->refresh();
        $this->dispatch('mensaje', texto: $msg, icono: $ok ? 'success' : 'error');
    }

    public function omitirGasto(): void
    {
        $c = $this->carga->refresh();
        if ($c->estado === FacturaCarga::APROBADA && $c->gasto_estado !== 'enviado') {
            GastoFacturaService::omitir($c);
            $this->carga->refresh();
            $this->dispatch('mensaje', texto: 'Gasto omitido para esta factura.', icono: 'success');
        }
    }

    private function cargarDesdeModelo(): void
    {
        $c = $this->carga->refresh();
        $this->enc = [
            'proveedor_sel'    => '',
            'rut'              => $c->rutFormateado() ?? '',
            'proveedor_nombre' => (string) $c->proveedor_nombre,
            'tipo_documento'   => (string) ($c->tipo_documento ?: 'factura'),
            'numero_documento' => $c->numero_documento,
            'fecha_documento'  => $c->fecha_documento?->format('Y-m-d'),
            'medio_pago'       => (string) $c->medio_pago,
            'neto'             => (int) $c->neto,
            'exento'           => (int) $c->exento,
            'iva'              => (int) $c->iva,
            'otros_impuestos'  => (int) $c->otros_impuestos,
            'descuento'        => (int) $c->descuento,
            'total'            => (int) $c->total,
        ];

        $this->lineas = $c->items->map(function (FacturaCargaItem $i) {
            $sel = match ($i->destino) {
                'subproducto' => $i->item_id ? 'sp-' . $i->item_id : '',
                'materia_prima' => $i->item_id ? 'mp-' . $i->item_id : '',
                'nueva_materia_prima' => 'nueva',
                'omitir' => 'omitir',
                default => '',
            };

            return [
                'id' => $i->id, 'linea' => $i->linea, 'codigo' => (string) $i->codigo, 'descripcion' => $i->descripcion,
                'cantidad' => (float) $i->cantidad, 'unidad' => (string) $i->unidad, 'descuento' => (int) $i->descuento, 'neto' => (int) $i->neto,
                'sel' => $sel, 'nueva_empresa' => $i->nueva_empresa ?: 'amasandería', 'nueva_formato' => $i->nueva_formato ?: '',
                'nueva_titulo' => (string) ($i->nueva_titulo ?: mb_convert_case(mb_strtolower((string) $i->descripcion), MB_CASE_TITLE)),
                'nueva_categoria' => $i->nueva_reventa ? 'subproducto' : (in_array($i->nueva_categoria, ['materia prima', 'insumo', 'maquinaria'], true) ? $i->nueva_categoria : 'materia prima'),
                'nueva_reventa' => (bool) $i->nueva_reventa, 'nueva_producto' => (string) $i->nueva_producto,
                'nueva_subcategoria' => (string) $i->nueva_subcategoria_id, 'nueva_precio_venta' => (int) $i->nueva_precio_venta,
                'nueva_codigo_barra' => (string) $i->nueva_codigo_barra,
                'sug' => $i->sugerido_id ? ($i->sugerido_tipo === 'subproducto' ? 'sp-' : 'mp-') . $i->sugerido_id : '',
                'sug_score' => $i->sugerido_score,
            ];
        })->all();
        $this->errores = [];
    }

    /* ---------------------------------------------------------------- */
    /*  Datos de apoyo                                                   */
    /* ---------------------------------------------------------------- */

    /** @return array{mp:array<int,array{id:int,label:string}>,sp:array<int,array{id:int,label:string}>,etq:array<string,string>} */
    #[Computed]
    public function opciones(): array
    {
        $mp = DB::table('materia_primas')->where('estado_id', 1)->orderBy('titulo')->get(['id', 'titulo', 'formato'])
            ->map(fn ($m) => ['id' => (int) $m->id, 'label' => ucfirst($m->titulo) . ' · ' . $m->formato])->all();
        $sp = DB::table('subproductos as s')->join('productos as p', 'p.id', '=', 's.producto_id')->orderBy('p.titulo')->orderBy('s.subtitulo')
            ->get(['s.id', 's.subtitulo', 'p.titulo as producto'])
            ->map(fn ($s) => ['id' => (int) $s->id, 'label' => ucwords(trim($s->producto . ' ' . $s->subtitulo))])->all();

        $etq = [];
        foreach ($mp as $o) { $etq['mp-' . $o['id']] = $o['label']; }
        foreach ($sp as $o) { $etq['sp-' . $o['id']] = $o['label']; }

        return ['mp' => $mp, 'sp' => $sp, 'etq' => $etq];
    }

    #[Computed]
    public function proveedorExistente(): ?Proveedor
    {
        $r = RutService::separar((string) ($this->enc['rut'] ?? ''));

        return $r ? Proveedor::where('rut', $r['rut'])->first() : null;
    }

    #[Computed]
    public function rutValido(): bool
    {
        return RutService::esValido((string) ($this->enc['rut'] ?? ''));
    }

    public function sumaLineas(): int
    {
        return (int) collect($this->lineas)->where('sel', '!=', 'omitir')->sum(fn ($l) => (int) $l['neto']);
    }

    public function editable(): bool
    {
        return $this->carga->editable();
    }

    /* ---------------------------------------------------------------- */
    /*  Edición                                                          */
    /* ---------------------------------------------------------------- */

    /** Al cambiar una línea se recalculan IVA y total. */
    public function updatedLineas($valor, $clave): void
    {
        [$i, $campo] = array_pad(explode('.', (string) $clave, 2), 2, null);
        if ($i === null || !isset($this->lineas[(int) $i])) {
            return;
        }
        if ($campo === 'bruto') {
            // Total de la línea con IVA incluido → neto
            $bruto = max(0, (int) round((float) $valor));
            $this->lineas[(int) $i]['neto'] = (int) round($bruto / (1 + (float) config('facturas.iva', 0.19)));
            return;
        }
        if (in_array($campo, ['neto', 'cantidad', 'descuento'], true)) {
            $this->lineas[(int) $i]['neto'] = max(0, (int) round((float) $this->lineas[(int) $i]['neto']));
        }
    }

    /** En boletas y vouchers se anota el total pagado y el neto/IVA se deducen de él. */
    public function updatedEncTotal(): void
    {
        if (in_array($this->enc['tipo_documento'] ?? '', ['boleta', 'voucher'], true)) {
            $base = max(0, (int) $this->enc['total'] - (int) $this->enc['exento'] - (int) $this->enc['otros_impuestos']);
            $this->enc['neto'] = (int) round($base / (1 + (float) config('facturas.iva', 0.19)));
            $this->enc['iva'] = $base - (int) $this->enc['neto'];
        }
    }

    public function updatedEncNeto(): void
    {
        $this->recalcularTotales();
    }

    public function updatedEncIva(): void
    {
        $this->recalcularTotales();
    }

    public function updatedEncOtrosImpuestos(): void
    {
        $this->recalcularTotales();
    }

    public function updatedEncExento(): void
    {
        $this->recalcularTotales();
    }

    private function recalcularTotales(): void
    {
        $this->enc['total'] = (int) $this->enc['neto'] + (int) $this->enc['exento'] + (int) $this->enc['iva'] + (int) $this->enc['otros_impuestos'];
    }

    /* ---------------------------------------------------------------- */
    /*  Asistente por pasos                                              */
    /* ---------------------------------------------------------------- */

    public function irAPaso(int $p, FacturaAprobacionService $svc): void
    {
        $p = max(1, min(3, $p));
        if ($this->editable()) {
            $this->guardar(false);
        }
        $this->paso = $p;
        $this->division = [];
        if ($p === 3) {
            $this->errores = $svc->bloqueos($this->carga->refresh());
        }
        if ($p === 2) {
            $this->actual = min($this->actual, max(0, count($this->lineas) - 1));
        }
    }

    /* ---------------------------------------------------------------- */
    /*  Líneas manuales (boletas y vouchers sin detalle)                 */
    /* ---------------------------------------------------------------- */

    /** Agrega una línea vacía para registrar a mano un producto, materia prima o insumo. */
    public function agregarLineaManual(int $neto = 0): void
    {
        if (!$this->editable()) {
            return;
        }
        $this->guardar(false);
        $c = $this->carga->refresh();
        $n = (int) FacturaCargaItem::where('carga_id', $c->id)->max('linea') + 1;
        $neto = max(0, $neto);
        $iva = (int) round($neto * (float) config('facturas.iva', 0.19));

        FacturaCargaItem::create([
            'carga_id' => $c->id, 'linea' => $n, 'codigo' => null, 'descripcion' => 'Ítem ' . $n,
            'cantidad' => 1, 'unidad' => null, 'precio_unitario_neto' => $neto, 'descuento' => 0,
            'neto' => $neto, 'iva' => $iva, 'total' => $neto + $iva,
        ]);
        $this->cargarDesdeModelo();
        $this->actual = max(0, count($this->lineas) - 1);
        $this->division = [];
    }

    /** Crea una sola línea con el neto del documento (luego se puede dividir en varios ítems). */
    public function lineaConTotal(): void
    {
        $this->agregarLineaManual((int) ($this->enc['neto'] ?? 0));
    }

    public function eliminarLinea(int $i): void
    {
        if (!$this->editable() || !isset($this->lineas[$i])) {
            return;
        }
        $this->guardar(false);
        $c = $this->carga->refresh();
        $id = $this->lineas[$i]['id'] ?? null;
        $item = $id ? FacturaCargaItem::where('carga_id', $c->id)->find($id) : null;
        if ($item) {
            $pos = $item->linea;
            $item->delete();
            FacturaCargaItem::where('carga_id', $c->id)->where('linea', '>', $pos)->decrement('linea');
        }
        $this->cargarDesdeModelo();
        $this->actual = max(0, min($this->actual, count($this->lineas) - 1));
        $this->division = [];
    }

    /** Elegir un proveedor ya registrado (útil en boletas y vouchers que no traen RUT). */
    public function updatedEncProveedorSel($valor): void
    {
        $p = $valor ? Proveedor::find((int) $valor) : null;
        if ($p) {
            $this->enc['rut'] = RutService::formatear((int) $p->rut, (string) $p->dv);
            $this->enc['proveedor_nombre'] = (string) $p->titulo;
        }
    }

    public function seleccionar(int $i): void
    {
        if (isset($this->lineas[$i])) {
            $this->actual = $i;
            $this->division = [];
        }
    }

    public function moverLinea(int $delta): void
    {
        $this->actual = max(0, min(count($this->lineas) - 1, $this->actual + $delta));
        $this->division = [];
    }

    /** Salta a la siguiente línea que aún no tiene asignación (da la vuelta al final). */
    public function siguientePendiente(): void
    {
        $n = count($this->lineas);
        for ($k = 1; $k <= $n; $k++) {
            $j = ($this->actual + $k) % $n;
            if ($this->lineas[$j]['sel'] === '') {
                $this->actual = $j;
                return;
            }
        }
        $this->dispatch('mensaje', texto: 'No quedan líneas sin asignar.', icono: 'success');
    }

    /* ---------------------------------------------------------------- */
    /*  Dividir una fila que agrupa varios productos                     */
    /* ---------------------------------------------------------------- */

    public function abrirDivision(int $i): void
    {
        if (!$this->editable() || !isset($this->lineas[$i])) {
            return;
        }
        $this->guardar(false);
        $this->division = ['i' => $i, 'texto' => '', 'items' => [], 'incluye_iva' => true, 'modo' => 'prorratear'];
    }

    public function cancelarDivision(): void
    {
        $this->division = [];
    }

    public function interpretarDetalle(DetalleLineaService $svc): void
    {
        if (!$this->division || trim((string) $this->division['texto']) === '') {
            $this->dispatch('mensaje', texto: 'Pega primero el detalle de los productos.', icono: 'error');
            return;
        }
        try {
            $r = $svc->interpretar((string) $this->division['texto']);
        } catch (DomainException $e) {
            $this->dispatch('mensaje', texto: $e->getMessage(), icono: 'error');
            return;
        }
        $this->division['items'] = $r['items'];
        $this->dispatch('mensaje', texto: count($r['items']) . ' producto(s) reconocidos' . ($r['origen'] === 'ia' ? ' con la IA' : '') . '. Revísalos antes de aplicar.', icono: 'success');
    }

    public function agregarItemDivision(): void
    {
        if ($this->division) {
            $this->division['items'][] = ['descripcion' => '', 'cantidad' => 1, 'unidad' => '', 'importe' => 0];
        }
    }

    public function quitarItemDivision(int $k): void
    {
        if ($this->division && isset($this->division['items'][$k])) {
            unset($this->division['items'][$k]);
            $this->division['items'] = array_values($this->division['items']);
        }
    }

    /** Vista previa del neto que recibiría cada producto. */
    public function repartoDivision(): array
    {
        if (!$this->division || count($this->division['items']) < 1) {
            return ['netos' => [], 'resto' => 0];
        }
        $neto = (int) ($this->lineas[$this->division['i']]['neto'] ?? 0);

        return DetalleLineaService::repartir($neto, $this->division['items'], (bool) $this->division['incluye_iva'], (string) $this->division['modo'], (float) config('facturas.iva', 0.19));
    }

    public function aplicarDivision(DetalleLineaService $svc): void
    {
        if (!$this->division) {
            return;
        }
        $i = (int) $this->division['i'];
        $id = $this->lineas[$i]['id'] ?? null;
        $item = $id ? FacturaCargaItem::where('carga_id', $this->carga->id)->find($id) : null;
        if (!$item) {
            return;
        }
        try {
            $n = $svc->dividir($item, $this->division['items'], (bool) $this->division['incluye_iva'], (string) $this->division['modo'], (int) Auth::id());
        } catch (DomainException $e) {
            $this->dispatch('mensaje', texto: $e->getMessage(), icono: 'error');
            return;
        }
        $this->division = [];
        $this->cargarDesdeModelo();
        $this->actual = $i;
        $this->dispatch('mensaje', texto: "La línea se dividió en {$n} productos. Asigna cada uno.", icono: 'success');
    }

    public function irALinea(int $i): void
    {
        $this->actual = $i;
        $this->paso = 2;
    }

    public function usarSugerencia(int $i): void
    {
        if (!empty($this->lineas[$i]['sug'])) {
            $this->lineas[$i]['sel'] = $this->lineas[$i]['sug'];
        }
    }

    public function usarSugerenciasFaltantes(): void
    {
        foreach ($this->lineas as $i => $l) {
            if ($l['sel'] === '' && $l['sug'] !== '') {
                $this->lineas[$i]['sel'] = $l['sug'];
            }
        }
    }

    /** Mientras la carga se transcribe, la página consulta el avance y carga los datos cuando terminan. */
    public function actualizar(): void
    {
        $this->carga = $this->carga->fresh();
        if (!in_array($this->carga->estado, [FacturaCarga::EN_COLA, FacturaCarga::PROCESANDO], true)) {
            $this->cargarDesdeModelo();
        }
    }

    public function guardar(bool $avisar = true): void
    {
        $c = $this->carga->refresh();
        if (!$c->editable()) {
            $this->dispatch('mensaje', texto: 'Esta carga ya no se puede editar.', icono: 'error');
            return;
        }

        $r = RutService::separar((string) ($this->enc['rut'] ?? ''));
        $provId = $r ? Proveedor::where('rut', $r['rut'])->value('id') : null;
        $fecha = Normalizador::fecha((string) ($this->enc['fecha_documento'] ?? ''));

        DB::transaction(function () use ($c, $r, $provId, $fecha) {
            $c->forceFill([
                'proveedor_rut'    => $r['rut'] ?? null,
                'proveedor_dv'     => $r['dv'] ?? null,
                'proveedor_nombre' => mb_substr(trim((string) $this->enc['proveedor_nombre']), 0, 120) ?: null,
                'proveedor_id'     => $provId,
                'tipo_documento'   => array_key_exists($this->enc['tipo_documento'], FacturaCarga::TIPOS_DOCUMENTO) ? $this->enc['tipo_documento'] : 'factura',
                'numero_documento' => Normalizador::numero($this->enc['numero_documento']) ? (int) Normalizador::numero($this->enc['numero_documento']) : null,
                'fecha_documento'  => $fecha,
                'medio_pago'       => in_array($this->enc['medio_pago'], Normalizador::MEDIOS_PAGO, true) ? $this->enc['medio_pago'] : null,
                'neto'             => (int) $this->enc['neto'],
                'exento'           => (int) $this->enc['exento'],
                'iva'              => (int) $this->enc['iva'],
                'otros_impuestos'  => (int) $this->enc['otros_impuestos'],
                'descuento'        => (int) $this->enc['descuento'],
                'total'            => (int) $this->enc['total'],
            ])->save();

            $iva = (float) config('facturas.iva', 0.19);
            foreach ($this->lineas as $l) {
                $item = FacturaCargaItem::where('carga_id', $c->id)->find($l['id']);
                if (!$item) {
                    continue;
                }
                $cant = max(0.001, (float) $l['cantidad']);
                $neto = max(0, (int) $l['neto']);
                $desc = max(0, (int) $l['descuento']);
                $sel = (string) $l['sel'];

                [$destino, $itemId] = match (true) {
                    str_starts_with($sel, 'sp-') => ['subproducto', (int) substr($sel, 3)],
                    str_starts_with($sel, 'mp-') => ['materia_prima', (int) substr($sel, 3)],
                    $sel === 'nueva' => ['nueva_materia_prima', null],
                    $sel === 'omitir' => ['omitir', null],
                    default => [null, null],
                };

                $ivaLinea = (int) round($neto * $iva);
                $cat = in_array($l['nueva_categoria'] ?? '', ['materia prima', 'subproducto', 'insumo', 'maquinaria'], true) ? $l['nueva_categoria'] : 'materia prima';
                $l['nueva_reventa'] = $cat === 'subproducto';
                $item->update([
                    'descripcion' => mb_substr(trim((string) $l['descripcion']), 0, 255) ?: $item->descripcion,
                    'codigo'      => trim((string) $l['codigo']) ?: null,
                    'unidad'      => trim((string) $l['unidad']) ?: null,
                    'cantidad'    => round($cant, 3),
                    'descuento'   => $desc,
                    'neto'        => $neto,
                    'iva'         => $ivaLinea,
                    'total'       => $neto + $ivaLinea,
                    'precio_unitario_neto' => round(($neto + $desc) / $cant, 4),
                    'destino'     => $destino,
                    'item_id'     => $itemId,
                    'nueva_empresa' => $destino === 'nueva_materia_prima' ? ($l['nueva_empresa'] ?: 'amasandería') : null,
                    'nueva_formato' => $destino === 'nueva_materia_prima' ? ($l['nueva_formato'] ?: null) : null,
                    'nueva_titulo'  => $destino === 'nueva_materia_prima' ? (mb_substr(trim((string) $l['nueva_titulo']), 0, 150) ?: null) : null,
                    'nueva_categoria' => $destino === 'nueva_materia_prima' ? $cat : null,
                    'nueva_reventa' => $destino === 'nueva_materia_prima' && !empty($l['nueva_reventa']),
                    'nueva_producto' => $destino === 'nueva_materia_prima' && !empty($l['nueva_reventa']) ? (((string) $l['nueva_producto']) ?: null) : null,
                    'nueva_subcategoria_id' => $destino === 'nueva_materia_prima' && !empty($l['nueva_reventa']) && $l['nueva_producto'] === 'nuevo' ? ((int) $l['nueva_subcategoria'] ?: null) : null,
                    'nueva_precio_venta' => $destino === 'nueva_materia_prima' && !empty($l['nueva_reventa']) ? max(0, (int) $l['nueva_precio_venta']) : null,
                    'nueva_codigo_barra' => $destino === 'nueva_materia_prima' && !empty($l['nueva_reventa']) ? (mb_substr(trim((string) $l['nueva_codigo_barra']), 0, 50) ?: null) : null,
                ]);
            }
        });

        $this->cargarDesdeModelo();
        if ($avisar) {
            $this->dispatch('mensaje', texto: 'Cambios guardados.', icono: 'success');
        }
    }

    /* ---------------------------------------------------------------- */
    /*  Acciones                                                         */
    /* ---------------------------------------------------------------- */

    public function aprobar(FacturaAprobacionService $svc, bool $siguiente = false)
    {
        $this->guardar(false);
        $carga = $this->carga->refresh();

        if ($bloqueos = $svc->bloqueos($carga)) {
            $this->errores = $bloqueos;
            $this->dispatch('mensaje', texto: 'Faltan datos para aprobar. Revisa la lista.', icono: 'error');
            return null;
        }

        // Si se eligió ingresar el gasto, los datos deben estar completos antes de aprobar
        $gastoActivo = (bool) config('gastos.activo');
        if ($gastoActivo && ($this->gasto['accion'] ?? '') === 'ingresar' && ($err = GastoFacturaService::validar($this->gasto))) {
            $this->errores = $err;
            $this->dispatch('mensaje', texto: $err[0], icono: 'error');
            $this->irAPaso(3, $svc);
            return null;
        }

        try {
            $r = $svc->aprobar($carga, (int) Auth::id(), ['con_stock' => $this->conStock, 'actualizar_costos' => $this->actualizarCostos]);
        } catch (DomainException $e) {
            $this->errores = [$e->getMessage()];
            $this->dispatch('mensaje', texto: $e->getMessage(), icono: 'error');
            return null;
        }

        // Gasto en App Gastos: un fallo no deshace la compra; queda registrado y se puede reintentar
        $msgGasto = '';
        if ($gastoActivo) {
            $c = $carga->refresh();
            if (($this->gasto['accion'] ?? '') === 'ingresar') {
                [$ok, $m] = GastoFacturaService::registrar($c, $this->gasto);
                $msgGasto = $ok ? ' ' . $m : ' ⚠ No se pudo registrar el gasto: ' . $m . ' Puedes reintentarlo abriendo la factura.';
            } else {
                GastoFacturaService::omitir($c);
                $msgGasto = ' Gasto omitido.';
            }
        }

        session()->flash('facturaAprobada', 'Compra CX-' . str_pad((string) $r['compra']->id, 6, '0', STR_PAD_LEFT) . ' registrada.' . ($r['avisos'] ? ' ' . implode(' ', $r['avisos']) : '') . $msgGasto);

        if ($siguiente) {
            $sig = FacturaCarga::where('estado', FacturaCarga::POR_REVISAR)->where('id', '!=', $carga->id)->orderByRaw('id > ? DESC', [$carga->id])->orderBy('id')->first();
            if ($sig) {
                return $this->redirectRoute('compras.facturas.revisar', ['carga' => $sig->id]);
            }
        }

        return $this->redirectRoute('compras.facturas');
    }

    public function rechazar(FacturaAprobacionService $svc)
    {
        try {
            $svc->rechazar($this->carga->refresh(), (int) Auth::id(), $this->rechazoMotivo);
        } catch (DomainException $e) {
            $this->dispatch('mensaje', texto: $e->getMessage(), icono: 'error');
            return null;
        }
        session()->flash('facturaAprobada', 'Factura rechazada.');

        return $this->redirectRoute('compras.facturas');
    }

    public function reprocesar(FacturaCargaService $svc): void
    {
        try {
            $svc->reintentar($this->carga->refresh(), (int) Auth::id());
            $this->cargarDesdeModelo();
            $this->dispatch('mensaje', texto: 'Enviada de nuevo a la IA. Se reemplazarán los datos al terminar; vuelve a la lista para seguirla.', icono: 'success');
        } catch (DomainException $e) {
            $this->dispatch('mensaje', texto: $e->getMessage(), icono: 'error');
        }
    }

    public function render()
    {
        return view('livewire.admin.compra.revisar-factura', [
            'logs' => $this->carga->logs()->latest('id')->limit(30)->get(),
            'editable' => $this->editable(),
            'formatos' => array_keys(MateriaPrima::FORMATOS),
            'empresas' => MateriaPrima::EMPRESAS,
            'proveedores' => $this->paso === 1 ? DB::table('proveedores')->orderBy('titulo')->get(['id', 'titulo', 'rut', 'dv']) : collect(),
            'productos' => $this->paso === 2 ? DB::table('productos')->orderBy('titulo')->get(['id', 'titulo']) : collect(),
            'subcategorias' => $this->paso === 2 ? DB::table('subcategorias as s')->join('categorias as c', 'c.id', '=', 's.categoria_id')->orderBy('c.titulo')->orderBy('s.titulo')->get(['s.id', 's.titulo', 'c.titulo as categoria']) : collect(),
        ]);
    }
}
