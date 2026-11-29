<?php

use Livewire\Attributes\Validate; 
use Livewire\Component;

new class extends Component
{
    public object $user;

    #[Validate('required')] 
    public string $password_actual;

    #[Validate('required')] 
    public string $password_nueva;

    #[Validate('required')]     
    public string $password_confirmacion;

    public function mount()
    {
        $this->user = Auth::user(); 
    }

    public function cambioPassworrd()
    {
        $this->validate(); 
    }
};
?>

<div>
    <section class="section-50 section-sm-top-80 section-sm-bottom-95">
        <div class="container">
        <div class="row justify-content-xs-center">
            <div class="col-xs-12">
                <h5 class="text-regular">Mi Información</h5>
                <div class="responsive-tabs responsive-tabs-button responsive-tabs-vertical offset-top-20 offset-sm-top-70">
                    <ul class="resp-tabs-list">
                        <li>Datos Personales</li>
                        <li>Cambio Contraseña</li>
                        <li>Compras</li>
                    </ul>
                    <div class="resp-tabs-container text-start">
                        <div>
                            <div class="row justify-content-xs-center">
                                <div class="col-sm-12 col-lg-12 my-3">
                                    <p>Nombre: {{$user->name}}</p>
                                </div>
                                <div class="col-sm-12 col-lg-12 my-3">
                                    <p>Email: {{$user->email}}</p>
                                </div>
                            </div>                            
                        </div>
                        <div>
                            <div class="row justify-content-xs-center">
                                <p>En proceso de implementación, pronto podrás cambiar tu contraseña</p>
                                <div class="col-sm-8 col-lg-6">
                                    <form wire:submit="cambioPassworrd" class="rd-mailform form-register text-center offset-top-20">
                                        @csrf
                                        <div class="form-group">
                                            <label class="form-label form-label-outside" for="contact-email">Password Actual</label>
                                            <input class="form-control" type="password" name="password_actual">
                                            <div>
                                                @error('password_actual')
                                                    <span class="text-danger">{{ $message }}</span>
                                                @enderror 
                                            </div>                                  
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label form-label-outside" for="contact-email">Password Nueva</label>
                                            <input class="form-control" type="password" name="password_nueva">
                                            <div>
                                                @error('password_nueva')
                                                    <span class="text-danger">{{ $message }}</span>
                                                @enderror 
                                            </div>                                  
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label form-label-outside" for="contact-email">Confirmar Password</label>
                                            <input class="form-control" type="password" name="password_confirmacion">
                                            <div>
                                                @error('password_confirmacion')
                                                    <span class="text-danger">{{ $message }}</span>
                                                @enderror 
                                            </div>                                  
                                        </div>                                                        
                                        <div class="offset-top-50">
                                            <button class="btn btn-primary-lighter btn-fullwidth btn-shadow" type="submit">Actualizar</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div>
                            <p>En proceso de implementación, pronto podrás visualizar tus pedidos</p>
                            <h4 class="font-default">Mis Pedidos</h4>
                            <div class="row offset-top-30 text-sm-start">
                                <div class="col-xs-12">
                                    <div class="table-responsive">
                                        <table class="table table-accent">
                                            <thead>
                                            <tr>
                                                <th>Fecha</th>
                                                <th>Total</th>
                                                <th>Cantidad</th>
                                                <th>Detalle</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <tr>
                                                <td>Item #1</td>
                                                <td>Description</td>
                                                <td>Subtotal</td>
                                                <td>$3.00</td>
                                            </tr>
                                            <tr>
                                                <td>Item #2</td>
                                                <td>Description</td>
                                                <td>Discount</td>
                                                <td>$3.00</td>
                                            </tr>
                                            <tr>
                                                <td>Item #3</td>
                                                <td>Description</td>
                                                <td>Shipping</td>
                                                <td>$3.00</td>
                                            </tr>
                                            <tr>
                                                <td>Item #4</td>
                                                <td>Description</td>
                                                <td>Tax</td>
                                                <td>$4.00</td>
                                            </tr>
                                            </tbody>
                                            <tfoot>
                                            <tr>
                                                <td>All Items</td>
                                                <td>Description</td>
                                                <td>Your Total</td>
                                                <td>$10.00</td>
                                            </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>                      
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </section>    
</div>