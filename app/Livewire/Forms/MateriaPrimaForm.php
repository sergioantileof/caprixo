<?php

namespace App\Livewire\Forms;

use App\Models\MateriaPrima;
use Illuminate\Validation\Rule;
use Livewire\Form;

class MateriaPrimaForm extends Form
{
    public ?int $id = null;

    public string $empresa = '';
    public string $categoria = '';
    public string $titulo = '';
    public string $formato = '';
    public $cantidad = 1;
    public $precio = 0;
    public $proveedor_id = '';
    public $estado_id = '';

    protected function rules(): array
    {
        return [
            'empresa'      => ['required', Rule::in(array_keys(MateriaPrima::EMPRESAS))],
            'categoria'    => ['required', Rule::in(array_keys(MateriaPrima::CATEGORIAS))],
            'titulo'       => ['required', 'string', 'max:150'],
            'formato'      => ['required', Rule::in(array_keys(MateriaPrima::FORMATOS))],
            'cantidad'     => ['required', 'integer', 'min:1'],
            'precio'       => ['required', 'integer', 'min:0'],
            'proveedor_id' => ['required', 'exists:proveedores,id'],
            'estado_id'    => ['required', Rule::in(array_keys(MateriaPrima::ESTADOS))],
        ];
    }

    public function setMateria(MateriaPrima $materia): void
    {
        $this->id           = $materia->id;
        $this->empresa      = $materia->empresa;
        $this->categoria    = $materia->categoria;
        $this->titulo       = $materia->titulo;
        $this->formato      = $materia->formato;
        $this->cantidad     = $materia->cantidad;
        $this->precio       = $materia->precio;
        $this->proveedor_id = $materia->proveedor_id;
        $this->estado_id    = $materia->estado_id;
    }

    /** Los cálculos SIEMPRE se rehacen en el servidor (no se confía en el navegador). */
    public function store(): MateriaPrima
    {
        $datos = $this->validate();

        return MateriaPrima::create($datos
            + MateriaPrima::calcular((int) $datos['precio'], (int) $datos['cantidad'])
            + ['user_id' => auth()->id()]);
    }

    public function update(): MateriaPrima
    {
        $datos = $this->validate();
        $materia = MateriaPrima::findOrFail($this->id);

        $materia->update($datos
            + MateriaPrima::calcular((int) $datos['precio'], (int) $datos['cantidad']));

        return $materia;
    }
}
