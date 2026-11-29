<section class="section">
    <div class="container-xl">
        <div class="row g-5">

            <!-- Formulario -->
            <div class="col-lg-7">
                <div class="auth-card">
                    <h2 class="h4 mb-1">Envíanos un mensaje</h2>
                    <p class="small mb-4" style="color:#5a6b5f;">Todos los campos marcados con * son obligatorios.</p>

                    <form id="formContacto" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="nombreContacto" class="form-label">Nombre *</label>
                                <input type="text" class="form-control" id="nombreContacto" required>
                                <div class="invalid-feedback">Ingresa tu nombre.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="apellidoContacto" class="form-label">Apellido *</label>
                                <input type="text" class="form-control" id="apellidoContacto" required>
                                <div class="invalid-feedback">Ingresa tu apellido.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="emailContacto" class="form-label">Correo electrónico *</label>
                                <input type="email" class="form-control" id="emailContacto" required>
                                <div class="invalid-feedback">Ingresa un correo válido.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="telefonoContacto" class="form-label">Teléfono</label>
                                <input type="tel" class="form-control" id="telefonoContacto" placeholder="56 9 ....">
                            </div>
                            <div class="col-12">
                                <label for="motivoContacto" class="form-label">Motivo</label>
                                <select class="form-select" id="motivoContacto">
                                    <option>Consulta general</option>
                                    <option>Pedido para eventos</option>
                                    <option>Reclamo o sugerencia</option>
                                    <option>Trabaja con nosotros</option>
                                    <option>Alianzas / prensa</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="mensajeContacto" class="form-label">Mensaje *</label>
                                <textarea class="form-control" id="mensajeContacto" rows="4" required></textarea>
                                <div class="invalid-feedback">Cuéntanos en qué te ayudamos.</div>
                            </div>
                            <div class="col-12 form-check">
                                <input type="checkbox" class="form-check-input" id="aceptaPoliticas" required>
                                <label class="form-check-label small" for="aceptaPoliticas">
                                    He leído y acepto las <a href="{{ route('politicas') }}" wire:navigate>políticas de privacidad</a>. *
                                </label>
                                <div class="invalid-feedback">Debes aceptar las políticas para continuar.</div>
                            </div>
                        </div>

                        <div id="alertaContactoOk" class="alert alert-success mt-4 d-none" role="alert">
                            ¡Gracias! Tu mensaje fue enviado — te responderemos dentro del día hábil. (Formulario de
                            demostración, no se envía a un servidor real).
                        </div>

                        <button type="submit" class="btn-caprixo mt-4 px-4">Enviar mensaje</button>
                    </form>
                </div>
            </div>

            <!-- Información -->
            <div class="col-lg-5">
                <div class="info-card mb-4">
                    <h3 class="h5 mb-3">Tienda Caprixo</h3>
                    <ul class="list-unstyled d-flex flex-column gap-3 mb-0">
                        <li class="d-flex gap-3">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#004B26"
                                stroke-width="2" style="flex:none;">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                <circle cx="12" cy="10" r="3" />
                            </svg>
                            <span class="small">
                                Mar Egeo 307, Quilicura, Santiago
                            </span>
                        </li>
                        <li class="d-flex gap-3">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#004B26"
                                stroke-width="2" style="flex:none;">
                                <path
                                    d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z" />
                            </svg>
                            <span class="small">+56 9 3718 4704</span>
                        </li>
                        <li class="d-flex gap-3">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#004B26"
                                stroke-width="2" style="flex:none;">
                                <path d="M4 4h16v16H4z" style="display:none;" />
                                <rect x="2" y="4" width="20" height="16" rx="2" />
                                <path d="M22 6l-10 7L2 6" />
                            </svg>
                            <span class="small">contacto@caprixo.cl</span>
                        </li>
                        <li class="d-flex gap-3">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
                                stroke="#004B26" stroke-width="2" style="flex:none;">
                                <circle cx="12" cy="12" r="10" />
                                <polyline points="12 6 12 12 16 14" />
                            </svg>
                            <span class="small">Lunes a Domingo, 07:00–21:00</span>
                        </li>
                    </ul>
                </div>
            </div>

        </div>
    </div>
</section>
