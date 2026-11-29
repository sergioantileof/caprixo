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
                        Ya casi estás dentro.
                    </h2>
                    <p style="color:#c9d6cc; max-width:34ch;">
                        Solo falta confirmar que este correo es tuyo. Te enviamos un código de 6 dígitos, revisa tu bandeja de entrada.
                    </p>                
                </div>
                <p class="small position-relative" style="color:#93a897;">© 2026 Caprixo</p>
            </div>

            <div class="col-lg-7 d-flex align-items-center justify-content-center p-4 p-md-5" style="background: var(--crema-2);">
                <div class="auth-card w-100" style="max-width: 460px;">
                    <div id="estadoIngresarCodigo">
                        <div class="otp-icon mb-3">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="var(--verde)"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="2" y="4" width="20" height="16" rx="2" />
                                <path d="M22 6l-10 7L2 6" />
                            </svg>
                        </div>
                        <p class="section-eyebrow mb-2">Verificación de correo</p>
                        <h1 class="h3 mb-2">Ingresa tu código</h1>
                        <p class="mb-4" style="color:#5a6b5f;">Enviamos un código de 6 dígitos a <strong
                                id="correoDestino" style="color:var(--verde-oscuro);">{{$email}}</strong>.
                            Ingrésalo a continuación &mdash; el foco pasa solo de un casillero a otro.</p>
                            
                        <form wire:submit.prevent="verificarCodigo">
                            <div class="otp-inputs mb-2" id="otpInputs">
                                <input type="text" wire:model="codigoOtp1" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-otp-index="0" aria-label="Dígito 1 del código" autocomplete="one-time-code">
                                <input type="text" wire:model="codigoOtp2" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-otp-index="1" aria-label="Dígito 2 del código">
                                <input type="text" wire:model="codigoOtp3" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-otp-index="2" aria-label="Dígito 3 del código">
                                <input type="text" wire:model="codigoOtp4" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-otp-index="3" aria-label="Dígito 4 del código">
                                <input type="text" wire:model="codigoOtp5" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-otp-index="4" aria-label="Dígito 5 del código">
                                <input type="text" wire:model="codigoOtp6" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-otp-index="5" aria-label="Dígito 6 del código">
                                {{-- <span class="otp-sep">&ndash;</span> --}}
                            </div>
                            <button type="submit" class="btn-caprixo w-100 py-2 mt-2">
                                Verificar Código
                            </button>
                        </form>

                        <div class="d-flex align-items-center justify-content-between mt-4">
                            <p class="small mb-0" style="color:#5a6b5f;">
                                ¿No te llegó el código? <a href="#" id="btnReenviar" class="fw-bold" style="pointer-events:none; color:#a9a08a;">Reenviar código</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@push('js')
    <script>

            const inputs = Array.from(document.querySelectorAll('.otp-box'));
            const form = document.getElementById('formOtp');
            const error = document.getElementById('otpError');

            // Código válido de demostración (en producción se valida contra el backend)
            const CODIGO_DEMO = '123456';

            inputs[0] && inputs[0].focus();

            inputs.forEach(function (input, idx) {
                input.addEventListener('input', function () {
                    input.value = input.value.replace(/[^0-9]/g, '').slice(0, 1);
                    input.classList.toggle('filled', input.value !== '');

                    if (input.value && idx < inputs.length - 1) {
                        inputs[idx + 1].focus();
                        inputs[idx + 1].select();
                    }
                });

                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Backspace' && !input.value && idx > 0) {
                        inputs[idx - 1].focus();
                        inputs[idx - 1].select();
                    }
                    if (e.key === 'ArrowLeft' && idx > 0) { inputs[idx - 1].focus(); }
                    if (e.key === 'ArrowRight' && idx < inputs.length - 1) { inputs[idx + 1].focus(); }
                });

                input.addEventListener('paste', function (e) {
                    e.preventDefault();
                    const pegado = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '');
                    if (!pegado) return;
                    pegado.split('').slice(0, inputs.length).forEach(function (char, i) {
                        inputs[i].value = char;
                        inputs[i].classList.add('filled');
                    });
                    const siguiente = Math.min(pegado.length, inputs.length - 1);
                    inputs[siguiente].focus();
                });

                input.addEventListener('focus', function () { input.select(); });
            });



    </script>
@endpush
</div>