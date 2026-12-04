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

    /** Archivo que el navegador está subiendo en este momento (de a uno; ya viene reducido desde el celular). */
    public $subida = null;

    /** @var array<int,\Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $pendientes = [];

    /** @var array<int,array{nombre:string,estado:string,mensaje:string,carga_id:?int}> */
    public array $resultados = [];

    public function updatedSubida(): void
    {
        $this->validateOnly('subida', ['subida' => ['nullable', 'file', 'max:' . ((int) config('facturas.max_mb', 12) * 1024)]], [
            'subida.max' => 'El archivo supera ' . config('facturas.max_mb', 12) . ' MB.',
            'subida.uploaded' => 'El servidor rechazó el archivo por tamaño (revisa upload_max_filesize / client_max_body_size).',
        ]);
    }

    /** El navegador avisa que terminó de subir un archivo: pasa a la lista de pendientes. */
    public function agregarSubida(): void
    {
        if ($this->subida) {
            $this->pendientes[] = $this->subida;
            $this->subida = null;
        }
    }

    public function quitar(int $indice): void
    {
        unset($this->pendientes[$indice]);
        $this->pendientes = array_values($this->pendientes);
    }

    public function subir(FacturaCargaService $svc): void
    {
        $lista = array_values($this->pendientes);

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

        $this->reset(['pendientes', 'subida']);
        $this->dispatch('mensaje', texto: $ok . ' factura(s) en cola de transcripción.', icono: $ok ? 'success' : 'warning');
    }

    public function render()
    {
        return view('livewire.admin.compra.subir-factura');
    }
}
