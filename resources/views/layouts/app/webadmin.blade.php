</html>
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.privado.head')
</head>
<body class="admin-body">

    @include('partials.privado.navegacion')

    <div class="admin-content">
        @include('partials.privado.top')

        <main class="admin-main">
            {{ $slot }}
        </main>
    </div>

    <!-- Modal de confirmación reutilizable -->
    <div class="modal fade admin-modal" id="adminModalConfirmar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <div class="kpi-icon rojo mx-auto mb-3" style="width:56px;height:56px;">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18" />
                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                        </svg>
                    </div>
                    <p class="fw-bold mb-1" style="color:var(--verde-oscuro);" id="adminConfirmarTexto">¿Confirmas esta
                        acción?</p>
                    <p class="small text-muted mb-4">Esta acción no se puede deshacer.</p>
                    <div class="d-flex gap-2 justify-content-center">
                        <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn-rojo px-4" id="adminConfirmarBtn">Sí, eliminar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @livewireScripts
    @include('partials.privado.javascript')
    @stack('js')
</body>
</html>