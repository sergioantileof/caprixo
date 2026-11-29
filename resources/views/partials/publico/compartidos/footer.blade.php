<footer class="footer-caprixo pt-5 pb-4 mt-5">
    <div class="container-xl">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="brand-mark mb-3">
                    <img src="{{ asset('assets/img/logo_caprixo.svg') }}" alt="Logo Caprixo"
                        style="width:42px;height:42px;">
                    <span class="brand-text">
                        <span class="brand-name" style="color:var(--crema);font-size:1.25rem;">Caprixo</span>
                        <span class="brand-tag">Empanadas &amp; Panadería</span>
                    </span>
                </div>
                <p class="fine mb-3" style="max-width: 34ch;">
                    Horno, masa y recetas con historia. Empanadas y panes horneados todos los días en Quilicura.
                </p>
                <div class="d-flex gap-2">
                    <a href="https://www.instagram.com/caprixocl/" class="social-dot" target="__blank"
                        title="Instagram">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="2" width="20" height="20" rx="5" />
                            <circle cx="12" cy="12" r="4" />
                            <circle cx="17.5" cy="6.5" r="1" />
                        </svg>
                    </a>
                    <a href="https://www.facebook.com/profile.php?id=61593453899951" class="social-dot" title="Facebook"
                        target="__blank">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z" />
                        </svg>
                    </a>
                    <a href="https://wa.me/56937184704?text=Hola, quiero comunicarme con Caprixo" class="social-dot"
                        title="WhatsApp" target="__blank">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path
                                d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
                        </svg>
                    </a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h5>Explorar</h5>
                <ul class="list-unstyled d-flex flex-column gap-2 small">
                    <li><a href="{{ route('home') }}" wire:navigate>Home</a></li>
                    <li><a href="{{ route('productos') }}" wire:navigate>Tienda</a></li>
                    <li><a href="{{ route('quienes.somos') }}" wire:navigate>Quiénes somos</a></li>
                    <li><a href="{{ route('contacto') }}" wire:navigate>Contáctenos</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h5>Categorías</h5>
                <ul class="list-unstyled d-flex flex-column gap-2 small">
                    {{-- <li><a href="{{ route('productos') }}#pizzas" wire:navigate>Pizzas</a></li> --}}
                    <li><a href="{{ route('productos') }}#empanadas-horno" wire:navigate>Empanadas al horno</a></li>
                    {{-- <li><a href="{{ route('productos') }}#empanadas-fritas" wire:navigate>Empanadas fritas</a></li> --}}
                    <li><a href="{{ route('productos') }}#panes" wire:navigate>Panes</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h5>Cuenta</h5>
                <ul class="list-unstyled d-flex flex-column gap-2 small">
                    <li><a href="{{ route('login') }}" wire:navigate>Iniciar sesión</a></li>
                    <li><a href="{{ route('registro') }}" wire:navigate>Regístrese</a></li>
                    <li><a href="{{ route('carro.compras') }}" wire:navigate>Mi carro</a></li>
                    <li><a href="{{ route('politicas') }}" wire:navigate>Políticas</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h5>Contacto</h5>
                <ul class="list-unstyled d-flex flex-column gap-2 small fine">
                    <li>Mar Egeo 307, Quilicura, Santiago</li>
                    <li>+56 9 3718 4704</li>
                    <li>contacto@caprixo.cl</li>
                    <li>Lun a Dom, 07:00–21:00</li>
                </ul>
            </div>
        </div>

        <hr class="my-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <p class="fine mb-0">© 2026 Caprixo. Todos los derechos reservados.</p>
        </div>
    </div>
</footer>
