<?php

namespace App\Livewire\Forms;

use App\Services\StockCalculator;
use App\Services\StockService;
use Illuminate\Validation\Rule;
use Livewire\Form;

class StockMovimientoForm extends Form
{
    /** Motivos permitidos por tipo de movimiento. */
    public const MOTIVOS = [
        'entrada' => ['compra', 'produccion', 'devolucion', 'otro'],
        'salida'  => ['uso', 'merma', 'consumo', 'otro'],
        'conteo'  => [],
    ];

    public string $clave = '';
    public string $tipo = 'entrada';
    public string $motivo = 'compra';
    public $cantidad = '';
    public $costo_unitario = '';
    public string $fecha = '';
    public string $documento = '';
    public $proveedor_id = '';
    public string $nota = '';

    protected function rules(): array
    {
        return [
            'clave'          => ['required', 'regex:/^(mp|sp)-\d+$/'],
            'tipo'           => ['required', Rule::in(array_keys(self::MOTIVOS))],
            'motivo'         => [
                $this->tipo === 'conteo' ? 'nullable' : 'required',
                Rule::in(self::MOTIVOS[$this->tipo] ?? []),
                function ($atributo, $valor, $fallar) {
                    // Las compras de productos y bebidas se registran en Compras > Recepción
                    if ($this->tipo === 'entrada' && $valor === 'compra' && (StockService::resolverItem($this->clave)['tipo'] ?? 'insumo') !== 'insumo') {
                        $fallar('Las compras de productos y bebidas se registran en Compras > Recepción.');
                    }
                },
            ],
            'cantidad'       => ['required', 'numeric', $this->tipo === 'conteo' ? 'min:0' : 'gt:0', 'max:99999999'],
            'costo_unitario' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'fecha'          => ['required', 'date'],
            'documento'      => ['nullable', 'string', 'max:40'],
            'proveedor_id'   => ['nullable', 'exists:proveedores,id'],
            'nota'           => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function messages(): array
    {
        return [
            'cantidad.gt'       => 'La cantidad debe ser mayor a 0.',
            'cantidad.min'      => 'El conteo no puede ser negativo.',
            'cantidad.numeric'  => 'La cantidad debe ser un número.',
            'motivo.in'         => 'Motivo no válido para este tipo de movimiento.',
        ];
    }

    /** Prepara el formulario para un ítem y un tipo (entrada, salida o conteo). */
    public function preparar(string $clave, string $tipo, string $tipoItem): void
    {
        $this->reset();
        $this->clave = $clave;
        $this->tipo = $tipo;
        // Las compras de insumos se registran aquí; las de productos y bebidas, en Compras > Recepción.
        $this->motivo = $tipo === 'entrada' ? ($tipoItem === 'insumo' ? 'compra' : 'produccion') : ($tipo === 'salida' ? 'uso' : '');
        $this->fecha = now()->format('Y-m-d\TH:i');
        $this->resetValidation();
    }

    /** Valida y guarda. Devuelve un texto con lo ocurrido. */
    public function guardar(): string
    {
        $this->validate();

        $item = StockService::resolverItem($this->clave);
        if (!$item) {
            throw new \InvalidArgumentException('El ítem no existe.');
        }
        $cantidad = (float) $this->cantidad;
        $costo = $this->costo_unitario === '' || $this->costo_unitario === null ? null : (float) $this->costo_unitario;
        $proveedor = $this->proveedor_id === '' || $this->proveedor_id === null ? null : (int) $this->proveedor_id;

        if ($this->tipo === 'conteo') {
            $r = StockService::contar($this->clave, $cantidad, $this->nota ?: null);

            return match ($r) {
                'inicial' => 'Conteo inicial registrado.',
                'ajuste'  => 'Ajuste registrado por la diferencia con el stock calculado.',
                default   => 'El conteo coincide con el stock calculado. No hubo cambios.',
            };
        }

        StockService::registrar(
            $this->clave,
            $this->tipo,
            $this->motivo,
            $this->tipo === 'salida' ? -$cantidad : $cantidad,
            $costo,
            $this->fecha,
            $this->documento ?: null,
            $proveedor,
            $this->nota ?: null
        );

        return ($this->tipo === 'entrada' ? 'Entrada' : 'Salida') . ' registrada: ' . (StockCalculator::MOTIVOS[$this->motivo] ?? $this->motivo) . '.';
    }
}
