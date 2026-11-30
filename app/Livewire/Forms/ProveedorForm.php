<?php

namespace App\Livewire\Forms;

use App\Models\Proveedor;
use App\Rules\RutChileno;
use App\Services\RutService;
use Livewire\Form;

class ProveedorForm extends Form
{
    public ?int $id = null;

    public string $rut = '';
    public string $titulo = '';
    public bool $activo = true;

    protected function rules(): array
    {
        return [
            'rut' => ['bail', 'required', 'string', new RutChileno, function ($attribute, $value, $fail) {
                $partes = RutService::separar($value);

                $existe = $partes && Proveedor::where('rut', $partes['rut'])
                    ->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))
                    ->exists();

                if ($existe) {
                    $fail('Ya existe un proveedor con este RUT.');
                }
            }],
            'titulo' => ['required', 'string', 'max:80'],
            'activo' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'max'      => 'Máximo :max caracteres.',
        ];
    }

    public function setProveedor(Proveedor $proveedor): void
    {
        $this->id     = $proveedor->id;
        $this->rut    = $proveedor->rut_formateado;
        $this->titulo = $proveedor->titulo;
        $this->activo = $proveedor->activo;
    }

    public function store(): Proveedor
    {
        $this->validate();

        return Proveedor::create($this->datos());
    }

    public function update(): Proveedor
    {
        $this->validate();

        $proveedor = Proveedor::findOrFail($this->id);
        $proveedor->update($this->datos());

        return $proveedor;
    }

    private function datos(): array
    {
        $partes = RutService::separar($this->rut);

        return [
            'rut'    => $partes['rut'],
            'dv'     => $partes['dv'],
            'titulo' => trim($this->titulo),
            'activo' => $this->activo,
        ];
    }
}
