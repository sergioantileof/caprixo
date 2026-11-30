<?php

namespace App\Livewire\Forms;

use App\Models\MateriaPrima;
use App\Models\Receta;
use App\Services\RecetaCostoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Form;

class RecetaForm extends Form
{
    public ?int $id = null;

    public string $titulo = '';
    public string $categoria = '';
    public string $descripcion = '';
    public $rendimiento = 1;
    public string $unidad_rendimiento = 'unidades';
    public $tiempo_preparacion = '';
    public $tiempo_coccion = '';

    public $margen_porcentaje = 0;
    public $comision_porcentaje = 0;
    public $costos_fijos = 0;
    public $estado_id = 1;

    /** [['uid', 'materia_prima_id', 'cantidad', 'unidad'], ...] */
    public array $ingredientes = [];
    /** [['uid', 'descripcion'], ...] */
    public array $pasos = [];

    protected function rules(): array
    {
        return [
            'titulo'              => ['required', 'string', 'max:150'],
            'categoria'           => ['required', Rule::in(array_keys(Receta::CATEGORIAS))],
            'descripcion'         => ['nullable', 'string', 'max:2000'],
            'rendimiento'         => ['required', 'integer', 'min:1', 'max:100000'],
            'unidad_rendimiento'  => ['required', 'string', 'max:30'],
            'tiempo_preparacion'  => ['nullable', 'integer', 'min:0', 'max:5000'],
            'tiempo_coccion'      => ['nullable', 'integer', 'min:0', 'max:5000'],
            'margen_porcentaje'   => ['required', 'numeric', 'min:0', 'max:1000'],
            'comision_porcentaje' => ['required', 'numeric', 'min:0', 'max:50'],
            'costos_fijos'        => ['required', 'integer', 'min:0'],
            'estado_id'           => ['required', Rule::in(array_keys(Receta::ESTADOS))],

            'ingredientes'                    => ['required', 'array', 'min:1'],
            'ingredientes.*.materia_prima_id' => ['required', 'exists:materia_primas,id'],
            'ingredientes.*.cantidad'         => ['required', 'numeric', 'gt:0'],
            'ingredientes.*.unidad'           => ['required', function ($attribute, $value, $fail) {
                $i = (int) explode('.', $attribute)[1];
                $materia = MateriaPrima::find($this->ingredientes[$i]['materia_prima_id'] ?? null);
                if ($materia && ! array_key_exists($value, RecetaCostoService::unidadesPermitidas($materia->formato))) {
                    $fail('Unidad no válida para este ingrediente.');
                }
            }],

            'pasos'                 => ['array'],
            'pasos.*.descripcion'   => ['required', 'string', 'max:1000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'ingredientes.required' => 'Agrega al menos un ingrediente.',
            'ingredientes.min'      => 'Agrega al menos un ingrediente.',
            'required'              => 'Este campo es obligatorio.',
            'numeric'               => 'Debe ser un número.',
            'integer'               => 'Debe ser un número entero.',
            'gt'                    => 'Debe ser mayor que cero.',
            'min'                   => 'Valor demasiado bajo.',
            'max'                   => 'Valor demasiado alto.',
            'exists'                => 'La opción seleccionada no es válida.',
            'in'                    => 'La opción seleccionada no es válida.',
        ];
    }

    /* ---------- estado inicial / carga ---------- */

    public function iniciar(): void
    {
        $this->reset();
        $this->margen_porcentaje   = config('recetas.margen_defecto');
        $this->comision_porcentaje = config('recetas.comision_tarjeta_defecto');
        $this->costos_fijos        = config('recetas.costos_fijos_defecto');
        $this->ingredientes = [$this->filaIngrediente()];
        $this->pasos = [];
    }

    public function setReceta(Receta $receta): void
    {
        $this->id                  = $receta->id;
        $this->titulo              = $receta->titulo;
        $this->categoria           = $receta->categoria;
        $this->descripcion         = (string) $receta->descripcion;
        $this->rendimiento         = $receta->rendimiento;
        $this->unidad_rendimiento  = $receta->unidad_rendimiento;
        $this->tiempo_preparacion  = $receta->tiempo_preparacion ?? '';
        $this->tiempo_coccion      = $receta->tiempo_coccion ?? '';
        $this->margen_porcentaje   = $receta->margen_porcentaje;
        $this->comision_porcentaje = $receta->comision_porcentaje;
        $this->costos_fijos        = $receta->costos_fijos;
        $this->estado_id           = $receta->estado_id;

        $this->ingredientes = $receta->ingredientes->map(fn ($l) => [
            'uid'              => Str::random(8),
            'materia_prima_id' => (string) $l->materia_prima_id,
            'cantidad'         => $l->cantidad,
            'unidad'           => $l->unidad,
        ])->all();

        $this->pasos = $receta->pasos->map(fn ($p) => [
            'uid'         => Str::random(8),
            'descripcion' => $p->descripcion,
        ])->all();
    }

    private function filaIngrediente(): array
    {
        return ['uid' => Str::random(8), 'materia_prima_id' => '', 'cantidad' => '', 'unidad' => ''];
    }

    /* ---------- filas de ingredientes y pasos ---------- */

    public function agregarIngrediente(): void
    {
        $this->ingredientes[] = $this->filaIngrediente();
    }

    public function quitarIngrediente(int $i): void
    {
        unset($this->ingredientes[$i]);
        $this->ingredientes = array_values($this->ingredientes);
    }

    public function agregarPaso(): void
    {
        $this->pasos[] = ['uid' => Str::random(8), 'descripcion' => ''];
    }

    public function quitarPaso(int $i): void
    {
        unset($this->pasos[$i]);
        $this->pasos = array_values($this->pasos);
    }

    public function moverPaso(int $i, int $delta): void
    {
        $j = $i + $delta;
        if (! isset($this->pasos[$i], $this->pasos[$j])) return;

        [$this->pasos[$i], $this->pasos[$j]] = [$this->pasos[$j], $this->pasos[$i]];
    }

    /* ---------- costeo ---------- */

    /** Costos por línea y resumen de precios con los valores actuales del formulario. */
    public function calculo(): array
    {
        $ids = collect($this->ingredientes)->pluck('materia_prima_id')->filter()->unique()->all();
        $materias = MateriaPrima::whereIn('id', $ids)->get()->keyBy('id');

        $lineas = [];
        $suma = 0;

        foreach ($this->ingredientes as $i => $ing) {
            $materia = $materias->get((int) ($ing['materia_prima_id'] ?? 0));

            if (! $materia) {
                $lineas[$i] = ['unidades' => [], 'costo_unitario' => 0, 'costo' => 0, 'formato' => null];
                continue;
            }

            $unidades = RecetaCostoService::unidadesPermitidas($materia->formato);
            $unidad = array_key_exists($ing['unidad'] ?? '', $unidades) ? $ing['unidad'] : array_key_first($unidades);
            $res = RecetaCostoService::costoLinea($materia, (float) ($ing['cantidad'] ?: 0), $unidad);

            $lineas[$i] = $res + ['unidades' => $unidades, 'formato' => $materia->formato, 'unidad' => $unidad];
            $suma += $res['costo'];
        }

        $resumen = RecetaCostoService::calcular(
            $suma,
            (float) ($this->margen_porcentaje ?: 0),
            (float) ($this->comision_porcentaje ?: 0),
            (int) ($this->costos_fijos ?: 0),
            (int) ($this->rendimiento ?: 1),
        );

        return ['lineas' => $lineas, 'resumen' => $resumen];
    }

    /* ---------- persistencia ---------- */

    /** Los cálculos SIEMPRE se rehacen en el servidor con los precios actuales. */
    public function store(): Receta
    {
        $this->validate();

        return DB::transaction(function () {
            $calculo = $this->calculo();
            $receta = Receta::create($this->datos($calculo['resumen']) + ['user_id' => auth()->id()]);
            $this->guardarDetalle($receta, $calculo['lineas']);

            return $receta;
        });
    }

    public function update(): Receta
    {
        $this->validate();

        return DB::transaction(function () {
            $calculo = $this->calculo();
            $receta = Receta::findOrFail($this->id);
            $receta->update($this->datos($calculo['resumen']));

            $receta->ingredientes()->delete();
            $receta->pasos()->delete();
            $this->guardarDetalle($receta, $calculo['lineas']);

            return $receta;
        });
    }

    private function datos(array $resumen): array
    {
        return [
            'titulo'              => $this->titulo,
            'categoria'           => $this->categoria,
            'descripcion'         => $this->descripcion !== '' ? $this->descripcion : null,
            'rendimiento'         => (int) $this->rendimiento,
            'unidad_rendimiento'  => $this->unidad_rendimiento,
            'tiempo_preparacion'  => $this->tiempo_preparacion !== '' ? (int) $this->tiempo_preparacion : null,
            'tiempo_coccion'      => $this->tiempo_coccion !== '' ? (int) $this->tiempo_coccion : null,
            'margen_porcentaje'   => (float) $this->margen_porcentaje,
            'comision_porcentaje' => (float) $this->comision_porcentaje,
            'costos_fijos'        => (int) $this->costos_fijos,
            'estado_id'           => (int) $this->estado_id,
        ] + collect($resumen)->except('costos_fijos')->all();
    }

    private function guardarDetalle(Receta $receta, array $lineas): void
    {
        foreach (array_values($this->ingredientes) as $i => $ing) {
            $receta->ingredientes()->create([
                'materia_prima_id' => (int) $ing['materia_prima_id'],
                'cantidad'         => (float) $ing['cantidad'],
                'unidad'           => $lineas[$i]['unidad'] ?? $ing['unidad'],
                'costo_unitario'   => $lineas[$i]['costo_unitario'],
                'costo'            => $lineas[$i]['costo'],
                'orden'            => $i + 1,
            ]);
        }

        foreach (array_values($this->pasos) as $i => $paso) {
            $receta->pasos()->create(['orden' => $i + 1, 'descripcion' => $paso['descripcion']]);
        }
    }
}
