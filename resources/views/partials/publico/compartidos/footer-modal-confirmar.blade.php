<div class="modal fade" id="modalPagoExitoso" tabindex="-1" aria-labelledby="modalPagoExitosoLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 18px; overflow:hidden; border:none;">
      <div class="modal-body text-center p-4 p-md-5">
        <div class="sello mx-auto mb-3" style="border-color: var(--verde); color: var(--verde); width:80px;height:80px;">
          <svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="var(--verde)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <h3 class="mb-2">¡Pago simulado con éxito!</h3>
        <p class="text-muted mb-4">Gracias por tu compra en Caprixo. Este es un pago de demostración, no se realizó ningún cobro real.</p>
        <div class="d-flex justify-content-center gap-4 mb-4">
          <div>
            <div class="small text-uppercase text-muted" style="letter-spacing:.08em;font-size:.68rem;">N° de orden</div>
            <div class="fw-bold" id="modalPagoOrden">CX-000000</div>
          </div>
          <div>
            <div class="small text-uppercase text-muted" style="letter-spacing:.08em;font-size:.68rem;">Total pagado</div>
            <div class="fw-bold text-rojo" id="modalPagoTotal">$0</div>
          </div>
        </div>
        <div class="d-grid gap-2">
          <button type="button" class="btn-caprixo" data-bs-dismiss="modal">Seguir comprando</button>
        </div>
      </div>
    </div>
  </div>
</div>