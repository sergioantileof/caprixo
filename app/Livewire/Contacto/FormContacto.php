<?php

namespace App\Livewire\Contacto;

use App\Jobs\Email\EmailContactoWeb;
use Livewire\Component;

class FormContacto extends Component
{

    public string $nombre;
    public string $apellido;
    public string $email;
    public string $celular;
    public string $motivo;
    public string $mensaje;
    public bool $aceptaPoliticas;

    protected $listeners = [
        'actualizaComponente' => 'render'
    ];

    protected array $rules = [
        'nombre' => ['required', 'string'],
        'apellido' => ['required', 'string'],
        'email' => ['required', 'email'],
        'celular' => ['required'],
        'motivo' => ['required', 'string'],
        'mensaje' => ['required', 'string'],
        'aceptaPoliticas' => ['required'],
    ];  

    public function enviarMensaje()
    {
        $this->validate($this->rules);

        try{

            EmailContactoWeb::dispatch($this->nombre, $this->apellido, $this->email, $this->celular, $this->motivo, $this->mensaje);

            $this->reset(["nombre", "apellido", "email", "celular", "motivo", "mensaje", "aceptaPoliticas"]);
            $this->dispatch("actualizaComponente");
            $this->dispatch("mensaje", texto:"Hemos recibido tu mensaje, en breve lo revisaremos y te daremos una respuesta.", icono:"success");

        }catch(\Exception $e)
        {
            $msj = 'ERROR: ' . $e->getMessage() . ' LINE: ' . $e->getLine() . ' FILE: ' . $e->getFile();
            $this->dispatch("actualizaComponente");
            $this->dispatch("mensaje", texto:$msj, icono:"error");

        }

    }

    public function render()
    {
        return view('livewire.contacto.form-contacto');
    }
}
