<?php

namespace App\Services;

use Brevo\Brevo;
use Brevo\TransactionalEmails\Requests\SendTransacEmailRequest;
use Brevo\TransactionalEmails\Types\SendTransacEmailRequestSender;
use Brevo\TransactionalEmails\Types\SendTransacEmailRequestToItem;
use Brevo\Exceptions\BrevoApiException;
use Brevo\Exceptions\BrevoException;
use Exception;

class GestorEmailService 
{

    private string $apiKey = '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';

    protected object $apiInstance;
        
    public ?string $nameSender;
    public ?string $emailSender;

    public ?string $nameReplyTo;
    public ?string $emailReplyTo;

    public string $template;
    public ?string $nameTo;
    public string $emailTo;

    public array $pathArchivo = [];
    public array $nameArchivo = [];

    public array $variables;
    public array $valores;

    public array $tags;
    public string $asunto;
    public string $messageId;
    public string $templateHTML;
    public string $contenidoCuerpo;

    public int $codigo;

    public function __construct()
    {
        $this->apiInstance = new Brevo($this->apiKey, ['timeout' => 30, 'maxRetries' => 3]);
        $this->nameSender = "Contacto Caprixo";
        $this->emailSender = "contacto@caprixo.cl";
    }

    /* Métodos para asignación de variables */
    public function setTo(string $email, string $name = NULL)
    {
        $this->nameTo = $name;
        $this->emailTo = $email;
    }

    public function setSender(string $email, string $name = NULL)
    {
        $this->nameSender = $name;
        $this->emailSender = $email;
    }

    public function setReplyTo(string $email, string $name = NULL)
    {
        $this->nameReplyTo = $name;
        $this->emailReplyTo = $email;
    }

    public function setAdjuntos(string $pathArchivo, string $nameArchivo)
    {
        $this->pathArchivo[] = $pathArchivo;
        $this->nameArchivo[] = $nameArchivo;
    }

    public function setTags(array $tags)
    {
        $this->tags = $tags;
    }

    public function setAsunto(string $asunto)
    {
        $this->asunto = $asunto;
    }

    public function setTemplateHTML(string $templateFile)
    {
        $this->template = $templateFile;
    }

    public function setContenidoVariable(array $variables)
    {
        $this->variables = $variables;
    }

    public function setContenidoValores(array $valores)
    {
        $this->valores = $valores;
    }


    /* Métodos para mostrar valores de variables */
    public function getMensajeId()
    {
        return $this->messageId;
    }

    public function getCodigo()
    {
        return $this->codigo;
    }    

    public function getContenidoCuerpo()
    {
        return $this->contenidoCuerpo;
    }

    public function preparaTemplateHTML()
    {
        
        $templateHTML = file_get_contents(storage_path($this->template));
        
        $mB = ['{email}'];
        
        foreach($this->variables as $variable){
            array_push($mB, $variable);
        }

        $mR = [$this->emailTo];

        foreach($this->valores as $valor){
            array_push($mR, $valor);
        }

        $templateHTML = str_replace($mB, $mR, $templateHTML);
        
        $this->contenidoCuerpo = $templateHTML;
        
        return $templateHTML;
    }

    public function enviarEmailBrevo()
    {

        $cuerpo['sender'] = ['name' => $this->nameSender, 'email' => $this->emailSender];
        $cuerpo['replyTo'] = ['name' => $this->nameReplyTo, 'email' => $this->emailReplyTo];
        $cuerpo['to'] = ['name' => $this->nameTo, 'email' => $this->emailTo];
        $cuerpo['htmlContent'] = $this->preparaTemplateHTML();
        $cuerpo['textContent'] = 'Este es un párrafo de prueba\nCódigo:';
        $cuerpo['subject'] = $this->asunto;

        if( !empty($this->pathArchivo) )
        {
            for($a = 0 ; $a < count($this->pathArchivo) ; $a++)
            {
                $existe = $this->pathArchivo[$a];
                if($existe){

                    $cuerpo['attachment'][] = [
                                    'content' => base64_encode(file_get_contents($this->pathArchivo[$a])),
                                    'name' => $this->nameArchivo[$a]
                                ];

                }
            }

            unset($this->pathArchivo);
            unset($this->nameArchivo);
        }
        
        if(!empty($this->tags))
        {
            $cuerpo['tags'] = $this->tags;
        }

        try {

            $result = $this->apiInstance->transactionalEmails->sendTransacEmail(
                new SendTransacEmailRequest([
                    'subject' => $cuerpo['subject'],
                    'htmlContent' => $cuerpo['htmlContent'],
                    'sender' => new SendTransacEmailRequestSender($cuerpo['sender']),
                    'to' => [
                        new SendTransacEmailRequestToItem($cuerpo['to']),
                    ],
                ])
            );

            $messageId = $result->messageId;

            $this->messageId = $messageId;
            $this->codigo = 200;

        }catch(BrevoApiException $e){

            $this->codigo = $e->getCode();
            $this->messageId = $e->getBody();
   
        }catch(BrevoException $e)
        {

            $this->messageId = $e->getMessage();
            $this->codigo = 400;

        }catch(Exception $e)
        {
            $this->messageId = $e->getMessage();
            $this->codigo = 400;        
        }

    }
}