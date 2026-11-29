<div>
    <form class="admin-panel p-4" id="formCrear" novalidate>
        <div id="crCampos">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="empresa">Empresa *</label>
                    <select class="form-select" required>
                        <option value="">Elegir...</option>
                        <option value="amasandería">Amasandería</option>
                        <option value="centro market">Centro Market</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="categoria">Categoría *</label>
                    <select class="form-select" required>
                        <option value="">Elegir...</option>
                        <option value="materia prima">Materia Prima</option>
                        <option value="subproducto">Subproducto</option>                        
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="estado">Estado *</label>
                    <select class="form-select" required>
                        <option value="">Elegir...</option>
                        <option value="1">Activo</option>
                        <option value="2">Inactivo</option>                    
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="${p}titulo">Título *</label>
                    <input type="text" class="form-control" maxlength="150" placeholder="Ej: Harina sin polvos de hornear 25 kg" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="proveedor">Proveedor *</label>
                    <select class="form-select" required>
                        <option value="">Elegir...</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="formato">Formato *</label>
                    <select class="form-select" required>
                        <option value="">Elegir...</option>
                        <option value="kilo">Kilo</option>
                        <option value="bolsa">Bolsa</option>
                        <option value="unidad">Unidad</option>
                        <option value="paquete">Paquete</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="cantidad">Cantidad *</label>
                    <input type="number" class="form-control" min="1" step="1" value="1" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="precio">Precio (IVA incl.) *</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" class="form-control" min="0" step="1" value="0" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="neto">Neto</label>
                    <input type="text" class="form-control" readonly tabindex="-1" style="background:var(--crema-2);">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="iva">IVA (19%)</label>
                    <input type="text" class="form-control" readonly tabindex="-1" style="background:var(--crema-2);">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="netounidad">Neto por unidad</label>
                    <input type="text" class="form-control" readonly tabindex="-1" style="background:var(--crema-2);">
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 justify-content-end mt-4">
            <a href="materias-primas.html" class="btn-outline-verde px-4 text-decoration-none">Cancelar</a>
            <button type="submit" class="btn-caprixo px-4">Guardar</button>
        </div>
    </form>
</div>