<?php

use Livewire\Component;

new class extends Component
{

};
?>

<div>
    <section class="bg-white text-center section-50 section-sm-100">
        <div class="container">
        <div class="row justify-content-xs-center">

            <div class="col-sm-8 col-lg-6">
            <div class="responsive-tabs responsive-tabs-modern responsive-tabs-modern-mod-1 responsive-tabs-horizontal">
                <div class="resp-tabs-container">
                    <div>
                        <div class="group-sm">
                            <a class="btn btn-facebook btn-icon btn-icon-left" href="#"><span class="icon icon-xs fa-facebook"></span><span>Facebook</span></a>
                            <a class="btn btn-google-plus btn-icon btn-icon-left" href="#"><span class="icon icon-xs fa-google-plus"></span><span>Google +</span></a>
                        </div>
                        <div class="divider-custom offset-top-30">
                            <p class="small text-uppercase">O</p>
                        </div>
                        <!-- RD Mailform-->
                        <form class="rd-mailform form-register text-center offset-top-20" method="POST" action="{{route('register.store')}}">
                            @csrf
                            <div class="form-group">
                                <label class="form-label form-label-outside" for="register-form-name">Name</label>
                                <input class="form-control" id="register-form-name" type="text" name="name" value="{{old('name')}}">
                                <div>
                                    @error('name') <span class="error">{{ $message }}</span> @enderror 
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label form-label-outside" for="register-form-email">E-mail</label>
                                <input class="form-control" id="register-form-email" type="email" name="email" value="{{old('email')}}">
                                <div>
                                    @error('email') <span class="error">{{ $message }}</span> @enderror 
                                </div>                                
                            </div>
                            <div class="form-group">
                                <label class="form-label form-label-outside" for="register-form-password">Password</label>
                                <input class="form-control" id="register-form-password" type="password" name="password">
                                <div>
                                    @error('password') <span class="error">{{ $message }}</span> @enderror 
                                </div>                                
                            </div>
                            <div class="form-group">
                                <label class="form-label form-label-outside" for="register-form-password-confirm">Confirm Password</label>
                                <input class="form-control" id="register-form-password-confirm" type="password" name="password_confirmation">
                                <div>
                                    @error('password-confirm') <span class="error">{{ $message }}</span> @enderror 
                                </div>                                
                            </div>
                            <div class="offset-top-50">
                                <button class="btn btn-primary-lighter btn-fullwidth btn-shadow" type="submit">Registrar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            </div>
        </div>
        </div>
    </section>
</div>