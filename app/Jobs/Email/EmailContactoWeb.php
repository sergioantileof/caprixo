<?php

namespace App\Jobs\Email;

use App\Services\GestorEmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class EmailContactoWeb implements ShouldQueue
{
    use Queueable;

    public string $nombre;
    public string $apellido;
    public string $email;
    public string $celular;
    public string $motivo;
    public string $mensaje;
    public string $emailDestino = 'contacto@caprixo.cl';

    /**
     * Create a new job instance.
     */
    public function __construct(string $nombre, string $apellido, string $email, string $celular, string $motivo, string $mensaje)
    {
        $this->nombre = $nombre;
        $this->apellido = $apellido;
        $this->email = $email;
        $this->celular = $celular;
        $this->motivo = $motivo;
        $this->mensaje = $mensaje;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {

        $templateFile = "app/public/emails/10-contacto-web.html";

        $email = $this->email;
        $nombre = ucwords($this->nombre . ' ' . $this->apellido);
        
        $NOMBRE = $nombre;
        $EMAIL = $email;
        $CELULAR = $this->celular;
        $MOTIVO = $this->motivo;
        $MENSAJE = nl2br($this->mensaje);
        
        $asunto = "$NOMBRE a realizado un contacto vía web de Caprixo";        

        $emailSend = new GestorEmailService();
        $emailSend->setTemplateHTML($templateFile);
        $emailSend->setContenidoVariable(['{NOMBRE}', '{EMAIL}', '{CELULAR}', '{MOTIVO}', '{MENSAJE}']);
        $emailSend->setContenidoValores([$NOMBRE, $EMAIL, $CELULAR, $MOTIVO, $MENSAJE]);
        $emailSend->setTags(['Email']);
        $emailSend->setAsunto($asunto);
        $emailSend->setTo($this->emailDestino, "Caprixo");
        $emailSend->setReplyTo($email, $nombre);
        $emailSend->enviarEmailBrevo();

        $mensajeId = $emailSend->getMensajeId();
        $codigoRespuesta = $emailSend->getCodigo();

    }
}
