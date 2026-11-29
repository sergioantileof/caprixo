<div>
    <section class="auth-shell">
        <div class="row g-0 w-100">
            <div class="col-lg-5 auth-visual d-none d-lg-flex flex-column justify-content-between p-5">
                <a href="{{route('home')}}" wire:navigate class="brand-mark text-decoration-none position-relative">
                    <img src="{{ asset('assets/img/logo_caprixo.svg') }}" alt="Logo Caprixo">
                    <span class="brand-text">
                        <span class="brand-name">Caprixo</span>
                        <span class="brand-tag">Empanadas &amp; Panadería</span>
                    </span>
                </a>
                <div class="position-relative">
                    <h2 class="mb-3" style="color:var(--crema);">
                        Únete a Caprixo.
                    </h2>
                    <p style="color:#c9d6cc; max-width:34ch;">
                        Crea tu cuenta y guarda tus direcciones, revisa tu historial de pedidos y recibe promociones exclusivas.
                    </p>
                </div>
                <p class="small position-relative" style="color:#93a897;">© 2026 Caprixo</p>
            </div>

            <div class="col-lg-7 d-flex align-items-center justify-content-center p-4 p-md-5" style="background: var(--crema-2);">
                <div class="auth-card w-100" style="max-width: 460px;">

                    <!-- =============== FORMULARIO: INGRESAR DATOS =============== -->
                    <p class="section-eyebrow mb-2">Cuenta Caprixo</p>
                    <h1 class="h3 mb-4">Crear una cuenta</h1>

                    <form wire:submit.prevent="register">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Nombre</label>
                                <input type="text" class="form-control" wire:model="name">
                                @error('name')
                                    <span class="text-danger small">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="lastname" class="form-label">Apellido</label>
                                <input type="text" class="form-control" wire:model="lastname">
                                @error('lastname')
                                    <span class="text-danger small">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="email" class="form-label">Correo electrónico</label>
                                <input type="email" class="form-control" wire:model="email">
                                @error('email')
                                    <span class="text-danger small">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label for="celular" class="form-label">Teléfono</label>
                                <input type="tel" class="form-control" wire:model="celular" placeholder="56 9 ....">
                                @error('celular')
                                    <span class="text-danger small">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="password" class="form-label">Contraseña</label>
                                <input type="password" class="form-control" wire:model="password" minlength="6">
                                @error('password')
                                    <span class="text-danger small">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
                                <input type="password" class="form-control" wire:model="password_confirmation"
                                    minlength="6">
                                @error('password_confirmation')
                                    <span class="text-danger small">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-12 form-check">
                                <input type="checkbox" class="form-check-input" wire:model="aceptoPolitica">
                                <label class="form-check-label small" for="aceptoPolitica">Acepto los <a href="{{ route('politicas') }}" wire:navigate>términos y políticas</a> de Caprixo.</label>
                                @error('aceptoPolitica')
                                    <span class="text-danger small">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <button type="submit" class="btn-caprixo w-100 py-2 mt-4">Crear cuenta</button>
                    </form>

                    <p class="text-center small mt-4 mb-0" style="color:#5a6b5f;">
                        ¿Ya tienes cuenta? <a href="{{ route('login') }}" wire:navigate class="fw-bold">Inicia Sesión</a>
                    </p>
                </div>
            </div>
        </div>
    </section>
</div>