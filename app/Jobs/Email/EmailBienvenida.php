<?php

namespace App\Jobs\Email;

use App\Services\GestorEmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class EmailBienvenida implements ShouldQueue
{
    use Queueable;

    public string $email;
    public string $nombre;

    /**
     * Create a new job instance.
     */
    public function __construct(string $email, string $nombre)
    {
        $this->email = $email;
        $this->nombre = $nombre;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {

        $templateFile = "storage/emails/02-bienvenida.html";

        $email = $this->email;
        $nombre = ucwords($this->nombre);
        
        $NOMBRE = $nombre;
        
        $asunto = "$NOMBRE, Bienvenido a Caprixo";        

        $emailSend = new GestorEmailService();
        $emailSend->setTemplateHTML($templateFile);
        $emailSend->setContenidoVariable(['{NOMBRE}']);
        $emailSend->setContenidoValores([$NOMBRE]);
        $emailSend->setTags(['Email']);
        $emailSend->setAsunto($asunto);
        $emailSend->setTo($email, $nombre);
        $emailSend->setReplyTo($email, $nombre);
        $emailSend->enviarEmailBrevo();

        $mensajeId = $emailSend->getMensajeId();
        $codigoRespuesta = $emailSend->getCodigo();

    }
}
