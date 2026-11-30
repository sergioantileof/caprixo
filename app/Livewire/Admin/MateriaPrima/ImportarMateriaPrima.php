<?php

namespace App\Livewire\Admin\MateriaPrima;

use App\Exports\MateriaPrimaPlantillaExport;
use App\Imports\LecturaPlana;
use App\Models\MateriaPrima;
use App\Models\Proveedor;
use App\Services\MateriaPrimaImportService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Excel as TipoExcel;
use Maatwebsite\Excel\Facades\Excel;

class ImportarMateriaPrima extends Component
{
    use WithFileUploads;

    public const MAX_ERRORES_VISIBLES = 100;

    public $archivo = null;

    /** Resumen de la validación (solo para mostrar; al importar se vuelve a leer y validar el archivo). */
    public ?array $resumen = null;
    public bool $omitirErrores = false;
    /** Cambia para vaciar el input de archivo. */
    public int $claveInput = 0;

    public function updatedArchivo(): void
    {
        $this->resumen = null;
        $this->omitirErrores = false;
        $this->resetValidation();

        $this->validate([
            'archivo' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ], [
            'archivo.mimes' => 'El archivo debe ser Excel (.xlsx, .xls) o CSV (.csv).',
            'archivo.max'   => 'El archivo no puede pesar más de 5 MB.',
        ]);

        $this->resumen = $this->procesar()['resumen'];
    }

    public function descargarPlantilla(string $formato = 'xlsx')
    {
        $ruts = Proveedor::orderBy('id')->limit(3)->get(['rut', 'dv'])
            ->map(fn ($p) => number_format($p->rut, 0, '', '.') . '-' . strtoupper($p->dv))
            ->all();

        $export = new MateriaPrimaPlantillaExport($ruts);

        return $formato === 'csv'
            ? Excel::download($export, 'plantilla_materias_primas.csv', TipoExcel::CSV)
            : Excel::download($export, 'plantilla_materias_primas.xlsx');
    }

    public function importar(): void
    {
        if (!$this->archivo) {
            $this->dispatch('mensaje', texto: 'Primero selecciona un archivo.', icono: 'error');

            return;
        }

        $analisis = $this->procesar()['analisis'];

        if ($analisis['fatal'] || $analisis['validas'] === 0) {
            $this->resumen = $this->resumir($analisis);
            $this->dispatch('mensaje', texto: 'No hay filas válidas para importar.', icono: 'error');

            return;
        }

        if ($analisis['con_error'] > 0 && !$this->omitirErrores) {
            $this->resumen = $this->resumir($analisis);
            $this->dispatch('mensaje', texto: 'Corrige el archivo o marca "Omitir filas con error".', icono: 'error');

            return;
        }

        try {
            $usuarioId = auth()->id();
            $ahora = now();

            DB::transaction(function () use ($analisis, $usuarioId, $ahora) {
                $filas = array_map(fn ($f) => [
                    'empresa'      => $f['empresa'],
                    'categoria'    => $f['categoria'],
                    'titulo'       => $f['titulo'],
                    'formato'      => $f['formato'],
                    'cantidad'     => $f['cantidad'],
                    'precio'       => $f['precio'],
                    'iva'          => $f['iva'],
                    'neto'         => $f['neto'],
                    'neto_unidad'  => $f['neto_unidad'],
                    'proveedor_id' => $f['proveedor_id'],
                    'user_id'      => $usuarioId,
                    'estado_id'    => $f['estado_id'],
                    'created_at'   => $ahora,
                    'updated_at'   => $ahora,
                ], $analisis['filas']);

                foreach (array_chunk($filas, 200) as $lote) {
                    MateriaPrima::insert($lote);
                }
            });
        } catch (\Throwable $e) {
            $this->dispatch('mensaje', texto: 'No se importó nada. Error: ' . $e->getMessage(), icono: 'error');

            return;
        }

        $importadas = $analisis['validas'];
        $omitidas = $analisis['con_error'];

        $this->reset(['archivo', 'resumen', 'omitirErrores']);
        $this->claveInput++;
        $this->dispatch('mensaje',
            texto: "Se importaron $importadas materias primas" . ($omitidas ? " ($omitidas filas con error omitidas)." : '.'),
            icono: 'success');
    }

    public function limpiar(): void
    {
        $this->reset(['archivo', 'resumen', 'omitirErrores']);
        $this->claveInput++;
        $this->resetValidation();
    }

    /** Lee el archivo y lo valida contra proveedores y materias primas existentes. */
    private function procesar(): array
    {
        $analisis = MateriaPrimaImportService::analizar(
            $this->leerArchivo(),
            $this->proveedores(),
            $this->existentes()
        );

        return ['analisis' => $analisis, 'resumen' => $this->resumir($analisis)];
    }

    private function leerArchivo(): array
    {
        $extension = strtolower($this->archivo->getClientOriginalExtension());

        if (in_array($extension, ['csv', 'txt'], true)) {
            return MateriaPrimaImportService::leerCsv((string) file_get_contents($this->archivo->getRealPath()));
        }

        $lector = new LecturaPlana();
        Excel::import($lector, $this->archivo, null, $extension === 'xls' ? TipoExcel::XLS : TipoExcel::XLSX);

        return $lector->filas;
    }

    /** ['76123456-K' => id] */
    private function proveedores(): array
    {
        return Proveedor::get(['id', 'rut', 'dv'])
            ->mapWithKeys(fn ($p) => [((int) $p->rut) . '-' . strtoupper($p->dv) => $p->id])
            ->all();
    }

    /** Claves de las materias primas que ya existen. */
    private function existentes(): array
    {
        return MateriaPrima::get(['empresa', 'formato', 'proveedor_id', 'titulo'])
            ->map(fn ($m) => MateriaPrimaImportService::clave($m->empresa, $m->formato, (int) $m->proveedor_id, $m->titulo))
            ->all();
    }

    private function resumir(array $a): array
    {
        return [
            'fatal'            => $a['fatal'],
            'ignoradas'        => $a['ignoradas'],
            'total'            => $a['total'],
            'validas'          => $a['validas'],
            'con_error'        => $a['con_error'],
            'errores'          => array_slice($a['errores'], 0, self::MAX_ERRORES_VISIBLES),
            'errores_total'    => count($a['errores']),
            'vista_previa'     => array_slice($a['filas'], 0, 10),
        ];
    }

    public function render()
    {
        return view('livewire.admin.materia-prima.importar-materia-prima', [
            'columnas' => MateriaPrimaImportService::COLUMNAS,
        ]);
    }
}
