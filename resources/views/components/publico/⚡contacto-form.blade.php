<?php

use Livewire\Attributes\Validate; 
use Livewire\Component;

new class extends Component
{
    #[Validate('required')] 
    public $email = '';
 
    #[Validate('required')] 
    public $nombre = '';

    #[Validate('required')]     
    public $mensaje = '';
 
    public function enviar()
    {
        $this->validate(); 
        return $this->redirect('/');
    }
};
?>

<div>
    <section class="text-center text-sm-start section-50 section-sm-top-100 section-sm-bottom-100">
        <div class="container">
        <div class="row justify-content-xs-center">
            <div class="col-md-8">
            <h4 class="font-default text-center">Contáctanos</h4>
            <p class="text-center">
                Estamos disponibles las 24 horas del día, los 7 días de la semana, correo electrónico o teléfono. También puede utilizar nuestro formulario de contacto rápido para hacernos cualquier pregunta sobre los productos que ofrecemos actualmente. Estaremos encantados de responder a sus preguntas.
            </p>
            <form wire:submit="enviar" class="rd-mailform form-contact-line text-start offset-top-35">
                <div class="form-inline-flex">
                    <div class="form-group">
                        <label class="form-label form-label-outside" for="email">E-mail</label>
                        <input class="form-control" type="email" placeholder="Ingresa tu email" wire::model="email">
                        <div>
                            @error('email') <span class="error">{{ $message }}</span> @enderror 
                        </div>
                    </div>
                </div>
                <div class="form-inline-flex">
                    <div class="form-group">
                        <label class="form-label form-label-outside" for="nombre">Nombre</label>
                        <input class="form-control" type="text" placeholder="Tu nombrre y apellido" wire::model="nombre">
                        <div>
                            @error('nombre') <span class="error">{{ $message }}</span> @enderror 
                        </div>                        
                    </div>
                </div>                
                <div class="form-group offset-top-15">
                    <label class="form-label form-label-outside" for="mensaje">Tu Mensaje</label>
                    <textarea class="form-control" placeholder="Escribe tu mensaje" wire::model="mensaje"></textarea>
                    <div>
                        @error('mensaje') <span class="error">{{ $message }}</span> @enderror 
                    </div>                    
                </div>
                <div class="offset-top-15">
                    <div class="form-inline-flex">
                        <div class="form-group">
                            <button class="btn btn-primary-lighter btn-fullwidth" type="submit">Enviar</button>
                        </div>
                    </div>
                </div>
            </form>
            </div>
            <div class="col-md-4 offset-top-50 offset-md-top-0 text-start">
                <aside class="inset-lg-left-70">
                    <div class="row">
                    <div class="col-xs-6 col-md-12">
                        <div class="h6 text-uppercase">Síganos</div>
                        <div class="text-subline offset-top-15"></div>
                        <div class="offset-top-25">
                        <ul class="list-inline">
                            <li><a class="icon icon-xs link-gray-light fa-facebook" href="#"></a></li>
                            <li><a class="icon icon-xs link-gray-light fa-twitter" href="#"></a></li>
                            <li><a class="icon icon-xs link-gray-light fa-google-plus" href="#"></a></li>
                            <li><a class="icon icon-xs link-gray-light fa-instagram" href="#"></a></li>
                        </ul>
                        </div>
                    </div>
                    <div class="col-xs-6 col-md-12 offset-top-50 offset-xs-top-0 offset-md-top-50">
                        <div class="block-info">
                            <div class="h6 text-uppercase">WhatsApp</div>
                            <div class="text-subline offset-top-15"></div>
                            <div class="offset-top-25">
                                <div class="unit unit-horizontal unit-middle unit-spacing-xs">
                                <div class="unit-left"><span class="icon icon-xs icon-primary text-middle mdi mdi-phone"></span></div>
                                <div class="unit-body"><a class="link-default" href="tel:#">+56 9 3718 4704</a></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xs-6 col-md-12 offset-top-50">
                        <div class="block-info">
                            <div class="h6 text-uppercase">Dirección</div>
                            <div class="text-subline offset-top-15"></div>
                            <div class="offset-top-25 unit unit-horizontal unit-spacing-xs">
                                <div class="unit-left"><span class="icon icon-xs icon-primary text-middle mdi mdi-map-marker"></span></div>
                                <div class="unit-body"><a class="link-default" href="#">Mar Egeo 307, Quilicura</a></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xs-6 col-md-12 offset-top-50">
                        <div class="block-info">
                            <div class="h6 text-uppercase">Horario</div>
                            <div class="text-subline offset-top-15"></div>
                            <div class="offset-top-25 unit unit-horizontal unit-spacing-xs">
                                <div class="unit-left"><span class="icon icon-xs icon-primary mdi mdi-clock text-middle"></span></div>
                                <div class="unit-body"><span class="text-dark inset-left-5">Domingo a Jueves: 12:00 a 23:00 hrs.</span></div>
                            </div>
                            <div class="offset-top-25 unit unit-horizontal unit-spacing-xs">
                                <div class="unit-left"><span class="icon icon-xs icon-primary mdi mdi-clock text-middle"></span></div>
                                <div class="unit-body"><span class="text-dark inset-left-5">Viernes y Sábado: 12:00 a 23:59 hrs.</span></div>
                            </div>
                        </div>
                    </div>
                    </div>
                </aside>
            </div>
        </div>
        </div>
    </section>
</div>