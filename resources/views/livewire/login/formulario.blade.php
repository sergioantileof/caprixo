<div>
    <section class="auth-shell">
        <div class="row g-0 w-100">
            <div class="col-lg-5 auth-visual d-none d-lg-flex flex-column justify-content-between p-5">
                <a href="{{route('home')}}" wire:navigate class="brand-mark text-decoration-none position-relative">
                    <img src="{{asset('assets/img/logo_caprixo.svg')}}" alt="Logo Caprixo">
                    <span class="brand-text">
                        <span class="brand-name">Caprixo</span>
                        <span class="brand-tag">Empanadas &amp; Panadería</span>
                    </span>
                </a>
                <div class="position-relative">
                    <h2 class="mb-3" style="color:var(--crema);">Bienvenido de vuelta.</h2>
                    <p style="color:#c9d6cc; max-width:34ch;">Inicia sesión para ver tu historial de pedidos, guardar
                        tus direcciones de despacho y pagar más rápido.</p>
                </div>
                <p class="small position-relative" style="color:#93a897;">© 2026 Caprixo</p>
            </div>

            <div class="col-lg-7 d-flex align-items-center justify-content-center p-4 p-md-5"
                style="background: var(--crema-2);">
                <div class="auth-card w-100" style="max-width: 440px;">
                    <p class="section-eyebrow mb-2">Cuenta Caprixo</p>
                    <h1 class="h3 mb-4">Iniciar sesión</h1>

                    @empty(!$mensaje)
                        <div class="alert alert-danger" role="alert">
                            {{ $mensaje }}
                        </div>
                    @endempty

                    @session('mensaje')
                        <div class="alert alert-danger" role="alert">
                            {{Session::get('mensaje')}}
                        </div>
                    @endsession

                    @if($reenviar)
                        <button type="button" class="btn-rojo w-100 py-2" wire:click="enviarOtpEmail">Enviar Código</button>
                        <br>
                        <br>
                    @endif

                    <form wire:submit.prevent="login">
                        <div class="mb-3">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" placeholder="tucorreo@ejemplo.com"
                                wire:model="email">
                            @error('email')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="mb-2">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" id="passLogin" placeholder="••••••••"
                                wire:model="password">
                            @error('password')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="recordarme">
                                <label class="form-check-label small" for="recordarme">Recordarme</label>
                            </div>
                            <a href="#" wire:navigate class="small">¿Olvidaste tu contraseña?</a>
                        </div>

                        <div id="alertaLoginOk" class="alert alert-success d-none" role="alert">
                            Sesión iniciada correctamente (demostración). ¡Bienvenido de vuelta a Caprixo!
                        </div>

                        <button type="submit" class="btn-caprixo w-100 py-2">Iniciar sesión</button>

                        <div class="input-divider">o continúa con</div>
                        <div class="row g-2">
                            <div class="col-12">
                                <a href="{{route('google.login')}}" class="btn-social w-100">
                                    <svg width="16" height="16" viewBox="0 0 24 24">
                                        <path fill="#4285F4"
                                            d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47a5.5 5.5 0 0 1-2.4 3.62v3h3.88c2.27-2.09 3.54-5.17 3.54-8.86z" />
                                        <path fill="#34A853"
                                            d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.87-3a7.4 7.4 0 0 1-11-3.9H1.1v3.09A12 12 0 0 0 12 24z" />
                                        <path fill="#FBBC05"
                                            d="M5.05 14.19a7.2 7.2 0 0 1 0-4.38V6.72H1.1a12 12 0 0 0 0 10.56z" />
                                        <path fill="#EA4335"
                                            d="M12 4.75c1.77 0 3.35.6 4.6 1.8l3.44-3.44C17.94 1.19 15.24 0 12 0A12 12 0 0 0 1.1 6.72l3.95 3.09A7.16 7.16 0 0 1 12 4.75z" />
                                    </svg>
                                    Google
                                </a>
                            </div>
                        </div>
                    </form>

                    <p class="text-center small mt-4 mb-0" style="color:#5a6b5f;">
                        ¿Aún no tienes cuenta? <a href="{{route('registro')}}" wire:navigate class="fw-bold">Regístrate Aquí</a>
                    </p>
                </div>
            </div>
        </div>
    </section>
</div>
