<div>
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb">Admin Caprixo / <a href="{{ route('materia.prima.list') }}" style="color:inherit;">Materias primas</a> / <span>Nueva</span></p>
            <h1>Nueva materia prima</h1>
            <p>Ingresa el precio con IVA incluido: el neto, el IVA y el neto por unidad se calculan solos.</p>
        </div>
        <a href="{{ route('materia.prima.list') }}" class="btn-outline-verde text-decoration-none">← Volver al listado</a>
    </div>

    <form class="admin-panel p-4" wire:submit.prevent="crearMateriaPrima">
        @include('partials.materia-prima-campos', ['proveedores' => $proveedores])

        <div class="d-flex gap-2 justify-content-end mt-4">
            <a href="{{ route('materia.prima.list') }}" class="btn-outline-verde px-4 text-decoration-none">Cancelar</a>
            <button type="submit" class="btn-caprixo px-4" wire:loading.attr="disabled" wire:target="crearMateriaPrima">Guardar</button>
        </div>
    </form>
</div>
