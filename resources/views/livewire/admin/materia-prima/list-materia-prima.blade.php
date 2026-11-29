<div>
    <div class="admin-panel">
        <div class="admin-toolbar">
            <div class="admin-toolbar-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="search" class="form-control" id="fBusqueda" placeholder="Buscar por título o proveedor...">
            </div>
            <select class="form-select" id="fEmpresa" style="max-width:170px;" aria-label="Empresa"></select>
            <select class="form-select" id="fCategoria" style="max-width:170px;" aria-label="Categoría"></select>
            <select class="form-select" id="fEstado" style="max-width:150px;" aria-label="Estado"></select>
            <button type="button" class="btn-outline-verde" id="btnLimpiar">Borrar filtros</button>
            <a href="{{route('materia.prima.crear')}}" class="btn-caprixo text-decoration-none">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" style="vertical-align:-3px;margin-right:4px;">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Nueva materia prima
            </a>            
            <span class="small ms-auto" style="color:#849486;"><span id="contador">0</span> registros</span>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th data-sort="titulo" role="button">Título</th>
                        <th data-sort="empresa" role="button">Empresa</th>
                        <th data-sort="categoria" role="button">Categoría</th>
                        <th>Proveedor</th>
                        <th>Formato</th>
                        <th data-sort="cantidad" role="button" style="text-align:right;">Cant.</th>
                        <th data-sort="precio" role="button" style="text-align:right;">Precio</th>
                        <th style="text-align:right;">Neto</th>
                        <th style="text-align:right;">IVA</th>
                        <th data-sort="neto_unidad" role="button" style="text-align:right;">Neto/unid.</th>
                        <th>Estado</th>
                        <th style="text-align:right;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tabla">
                    <tr>
                        <td>
                            <div class="cell-main">titulo</div>
                        </td>
                        <td>empresa</td>
                        <td>categoria</td>
                        <td>proveedor_id</td>
                        <td>formato<td>
                        <td style="text-align:right;">cantidad</td>
                        <td style="text-align:right;">precio</td>
                        <td style="text-align:right;">neto</td>
                        <td style="text-align:right;">iva</td>
                        <td style="text-align:right;" class="cell-main">neto_unidad</td>
                        <td><span class="badge-estado ${activo ? 'badge-activo' : 'badge-inactivo'}">estado_id</span></td>
                        <td>
                            <div class="row-actions justify-content-end">
                                <button type="button" class="icon-btn edit" data-editar="id" aria-label="Editar titulo">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                        <path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z" />
                                    </svg>
                                </button>
                                <button type="button" class="icon-btn delete" data-eliminar="${m.id}" data-nombre="${m.titulo}" aria-label="Eliminar ${m.titulo}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 6h18" />
                                        <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div id="vacio" class="text-center py-5 d-none">
            <p class="fw-bold mb-1" style="color:var(--verde-oscuro);">No se encontraron materias primas</p>
            <p class="small mb-0" style="color:#849486;">Prueba con otros filtros.</p>
        </div>
        <div class="admin-pagination">
            <span class="info" id="pagInfo"></span>
            <div class="d-flex gap-2">
                <button type="button" class="btn-outline-verde px-3" id="pagPrev">← Anterior</button>
                <button type="button" class="btn-outline-verde px-3" id="pagNext">Siguiente →</button>
            </div>
        </div>
    </div>

    <!-- =============== MODAL: EDITAR =============== -->
    <div class="modal fade admin-modal" id="modalEditar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalEditarTitulo">Editar materia prima</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditar" novalidate>
                        <input type="hidden" id="edId">
                        <div id="edCampos"></div>
                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" class="btn-outline-verde px-4"
                                data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn-caprixo px-4">Guardar cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de confirmación reutilizable -->
    <div class="modal fade admin-modal" id="adminModalConfirmar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <div class="kpi-icon rojo mx-auto mb-3" style="width:56px;height:56px;">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18" />
                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                        </svg>
                    </div>
                    <p class="fw-bold mb-1" style="color:var(--verde-oscuro);" id="adminConfirmarTexto">
                        ¿Confirmas esta acción?
                    </p>
                    <p class="small text-muted mb-4">
                        Esta acción no se puede deshacer.
                    </p>
                    <div class="d-flex gap-2 justify-content-center">
                        <button type="button" class="btn-outline-verde px-4" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn-rojo px-4" id="adminConfirmarBtn">Sí, eliminar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>