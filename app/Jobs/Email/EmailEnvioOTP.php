<?php

namespace App\Jobs\Email;

use App\Models\OtpCodigo;
use App\Services\GestorEmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class EmailEnvioOTP implements ShouldQueue
{
    use Queueable;

    public string $email;
    public string $nombre;
    public string $proceso;

    /**
     * Create a new job instance.
     */
    public function __construct(string $email, string $nombre, string $proceso)
    {
        $this->email = $email;
        $this->nombre = $nombre;
        $this->proceso = $proceso;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {

        $templateFile = "storage/emails/01-otp-verificacion-email.html";

        $email = strtolower($this->email);
        $nombre = ucwords($this->nombre);
        $minutos = 10;
        $proceso = strtolower($this->proceso);

        $NOMBRE = $nombre;
        $CODIGO_OTP = rand(100000, 999999);
        $HORA_EXPIRACION = NOW()->addMinutes($minutos)->format("Y-m-d H:i:s");
        
        OtpCodigo::create(["codigo" => $CODIGO_OTP, "email" => $email, "fecha_expiracion" => $HORA_EXPIRACION, "proceso" => $proceso, "estado_id" => 1, "created_at" => NOW(), "updated_at" => NOW()]);
        
        $asunto = "Confirma tu correo electrónico " . $CODIGO_OTP;
        
        $emailSend = new GestorEmailService();
        $emailSend->setTemplateHTML($templateFile);
        $emailSend->setContenidoVariable(['{NOMBRE}', '{CODIGO_OTP}', '{HORA_EXPIRACION}']);
        $emailSend->setContenidoValores([$NOMBRE, $CODIGO_OTP, $HORA_EXPIRACION]);
        $emailSend->setTags(['Email']);
        $emailSend->setAsunto($asunto);
        $emailSend->setTo($email, $nombre);
        $emailSend->setReplyTo($email, $nombre);
        $emailSend->enviarEmailBrevo();

        $mensajeId = $emailSend->getMensajeId();
        $codigoRespuesta = $emailSend->getCodigo();

    }
}
