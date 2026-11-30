<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / Comunicaciones / <span>Consentimientos</span></p>
            <h1>Consentimientos (opt-in)</h1>
            <p>Los mensajes comerciales solo se envían a quienes autorizaron el canal. Activa un permiso únicamente si el cliente lo dio (formulario, local, WhatsApp). Las bajas siempre se respetan.</p>
        </div>
    </div>
    @include('livewire.admin.comunicacion._menu')

    <div class="admin-panel">
        <div class="admin-toolbar flex-wrap">
            <input type="search" class="form-control" style="max-width:260px;" wire:model.live.debounce.300ms="busqueda" placeholder="Nombre, email o celular..." aria-label="Buscar">
            <select class="form-select" style="max-width:220px;" wire:model.live="filtro" aria-label="Filtro">
                <option value="">Todos</option><option value="email">Con opt-in email</option><option value="whatsapp">Con opt-in WhatsApp</option>
                <option value="bajas">Con alguna baja</option><option value="sin">Sin ningún permiso</option>
            </select>
            <span class="small ms-auto text-muted"><strong>{{ $usuarios->total() }}</strong> clientes</span>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Cliente</th><th>Email</th><th>Celular</th><th>Permiso email</th><th>Permiso WhatsApp</th></tr></thead>
                <tbody>
                @foreach ($usuarios as $u)
                    <tr wire:key="u-{{ $u->id }}">
                        <td><div class="cell-main">{{ trim($u->name . ' ' . $u->lastname) }}</div><div class="cell-sub">{{ $u->codigo }}</div></td>
                        <td class="cell-sub">{{ $u->email }}</td>
                        <td class="cell-sub">{{ $u->celular }}</td>
                        @foreach ([['email', $u->email_ok, $u->baja_email_at], ['whatsapp', $u->wsp_ok, $u->baja_wsp_at]] as [$canal, $ok, $baja])
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="c_{{ $canal }}_{{ $u->id }}" @checked($ok)
                                            wire:click="alternar({{ $u->id }}, '{{ $canal }}')" aria-label="Permiso {{ $canal }} de {{ $u->name }}">
                                    </div>
                                    @if ($baja)<span class="small text-danger">Baja {{ \Carbon\Carbon::parse($baja)->format('d-m-Y') }}</span>@endif
                                </div>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $usuarios->links() }}</div>
    </div>
</div>
