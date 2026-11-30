<?php

namespace App\Livewire\Forms;

use App\Models\Subproducto;
use Livewire\Form;

class SubproductoForm extends Form
{
    public const IMAGEN_DEFECTO = 'https://caprixo.cl/assets/img/productos/imagen_producto_no_disponible.png';

    public ?int $idSubproducto = null;
    public string $codigo_barra = '';
    public string $subtitulo = '';
    public ?int $precio = null;
    /** Precio de compra neto (sin IVA) por unidad. Opcional. */
    public int|float|string|null $precioCompraNeto = null;
    public ?string $imagen = self::IMAGEN_DEFECTO;
    public string $tipo_venta = '';
    public string $descripcion = '';
    public ?int $productoId = null;
    /** Opcional: el subproducto puede no tener proveedor. */
    public int|string|null $proveedorId = null;
    public bool $publico = false;
    public bool $activo = true;

    public function rules(): array
    {
        return [
            'codigo_barra' => ['required', 'min:10', 'max:40'],
            'subtitulo'    => ['required', 'max:40'],
            'productoId'   => ['required', 'exists:productos,id'],
            'proveedorId'  => ['nullable', 'exists:proveedores,id'],
            'precio'       => ['required', 'integer', 'min:0'],
            'precioCompraNeto' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'tipo_venta'   => ['required', 'in:precio,unidad'],
            'imagen'       => ['required', 'string', 'max:250'],
            'descripcion'  => ['required', 'string', 'min:5', 'max:250'],
        ];
    }

    public function messages(): array
    {
        return [
            'proveedorId.exists' => 'El proveedor seleccionado no existe.',
            'precioCompraNeto.numeric' => 'El precio de compra neto debe ser un número.',
            'precioCompraNeto.min' => 'El precio de compra neto no puede ser negativo.',
        ];
    }

    /** Formulario limpio para un subproducto nuevo (con la imagen por defecto). */
    public function nuevo(): void
    {
        $this->reset();
        $this->imagen = self::IMAGEN_DEFECTO;
        $this->resetValidation();
    }

    public function cargar(Subproducto $subproducto): void
    {
        $this->idSubproducto = $subproducto->id;
        $this->codigo_barra  = (string) $subproducto->codigo_barra;
        $this->subtitulo     = (string) $subproducto->subtitulo;
        $this->precio        = $subproducto->precio;
        $this->precioCompraNeto = $subproducto->precio_compra_neto;
        $this->imagen        = $subproducto->imagen ?: self::IMAGEN_DEFECTO;
        $this->tipo_venta    = (string) $subproducto->tipo_venta;
        $this->descripcion   = (string) $subproducto->descripcion;
        $this->productoId    = $subproducto->producto_id;
        $this->proveedorId   = $subproducto->proveedor_id;
        $this->publico       = (bool) $subproducto->publico;
        $this->activo        = (int) $subproducto->estado_id === 1;
        $this->resetValidation();
    }

    /** Datos listos para guardar (proveedor vacío => NULL). */
    public function datos(): array
    {
        return [
            'codigo_barra' => $this->codigo_barra,
            'subtitulo'    => $this->subtitulo,
            'precio'       => $this->precio,
            'precio_compra_neto' => $this->precioCompraNeto === '' || $this->precioCompraNeto === null ? null : round((float) $this->precioCompraNeto, 2),
            'imagen'       => $this->imagen ?: self::IMAGEN_DEFECTO,
            'tipo_venta'   => $this->tipo_venta,
            'descripcion'  => $this->descripcion,
            'producto_id'  => $this->productoId,
            'proveedor_id' => $this->proveedorId === '' || $this->proveedorId === null ? null : (int) $this->proveedorId,
            'publico'      => $this->publico,
            'activo'       => $this->activo,
            'estado_id'    => $this->activo ? 1 : 2,
        ];
    }
}
