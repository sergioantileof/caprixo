<?php

namespace App\Livewire\Admin\Compra;

use App\Services\Facturas\FacturaCargaService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

/** Subir facturas desde el computador o tomar una foto con el celular. */
class SubirFactura extends Component
{
    use WithFileUploads;

    /** @var array<int,\Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $archivos = [];
    public $foto = null;

    /** @var array<int,array{nombre:string,estado:string,mensaje:string,carga_id:?int}> */
    public array $resultados = [];

    public function updatedFoto(): void
    {
        $this->validateOnly('foto', ['foto' => ['nullable', 'file', 'max:' . (int) config('facturas.max_mb', 12) * 1024]], [], ['foto' => 'foto']);
    }

    public function quitar(int $indice): void
    {
        unset($this->archivos[$indice]);
        $this->archivos = array_values($this->archivos);
    }

    public function subir(FacturaCargaService $svc): void
    {
        $lista = array_values($this->archivos);
        if ($this->foto) {
            $lista[] = $this->foto;
        }

        $max = (int) config('facturas.max_por_lote', 40);
        if (!$lista) {
            $this->dispatch('mensaje', texto: 'Elige al menos una factura o toma una foto.', icono: 'error');
            return;
        }
        if (count($lista) > $max) {
            $this->dispatch('mensaje', texto: "Máximo {$max} archivos por vez.", icono: 'error');
            return;
        }

        $this->resultados = [];
        $ok = 0;
        foreach ($lista as $f) {
            $nombre = $f->getClientOriginalName();
            try {
                $r = $svc->subir((string) file_get_contents($f->getRealPath()), $nombre, (int) Auth::id());
                $this->resultados[] = [
                    'nombre' => $nombre,
                    'estado' => $r['duplicada'] ? 'duplicada' : 'ok',
                    'mensaje' => $r['duplicada'] ? 'Este archivo ya estaba cargado (carga N° ' . $r['carga']->id . ').' : 'Recibida; se está transcribiendo.',
                    'carga_id' => $r['carga']->id,
                ];
                $ok += $r['duplicada'] ? 0 : 1;
            } catch (DomainException $e) {
                $this->resultados[] = ['nombre' => $nombre, 'estado' => 'error', 'mensaje' => $e->getMessage(), 'carga_id' => null];
            } catch (Throwable $e) {
                report($e);
                $this->resultados[] = ['nombre' => $nombre, 'estado' => 'error', 'mensaje' => 'No se pudo guardar el archivo.', 'carga_id' => null];
            }
        }

        $this->reset(['archivos', 'foto']);
        $this->dispatch('mensaje', texto: $ok . ' factura(s) en cola de transcripción.', icono: $ok ? 'success' : 'warning');
    }

    public function render()
    {
        return view('livewire.admin.compra.subir-factura');
    }
}
