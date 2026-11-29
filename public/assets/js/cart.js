/* =========================================================
   CAPRIXO — Carro de compras
   Persistencia en localStorage para que el carro se mantenga
   al navegar entre Home, Catálogo, Detalle del carro, etc.
   ========================================================= */

const CAPRIXO_STORAGE_KEY = "caprixo_cart_v1";

const CaprixoCart = (function () {

  function getCart() {
    try {
      const raw = localStorage.getItem(CAPRIXO_STORAGE_KEY);
      return raw ? JSON.parse(raw) : {};
    } catch (e) {
      return {};
    }
  }

  function saveCart(cart) {
    localStorage.setItem(CAPRIXO_STORAGE_KEY, JSON.stringify(cart));
    document.dispatchEvent(new CustomEvent("caprixo:cart-updated"));
  }

  function findProduct(id) {
    return (typeof CAPRIXO_PRODUCTS !== "undefined")
      ? CAPRIXO_PRODUCTS.find(p => p.id === id)
      : null;
  }

  function add(id, qty) {
    qty = qty || 1;
    const cart = getCart();
    cart[id] = (cart[id] || 0) + qty;
    saveCart(cart);
  }

  function setQty(id, qty) {
    const cart = getCart();
    if (qty <= 0) {
      delete cart[id];
    } else {
      cart[id] = qty;
    }
    saveCart(cart);
  }

  function increment(id) {
    const cart = getCart();
    cart[id] = (cart[id] || 0) + 1;
    saveCart(cart);
  }

  function decrement(id) {
    const cart = getCart();
    if (!cart[id]) return;
    cart[id] -= 1;
    if (cart[id] <= 0) delete cart[id];
    saveCart(cart);
  }

  function remove(id) {
    const cart = getCart();
    delete cart[id];
    saveCart(cart);
  }

  function clear() {
    saveCart({});
  }

  function count() {
    const cart = getCart();
    return Object.values(cart).reduce((a, b) => a + b, 0);
  }

  function lines() {
    const cart = getCart();
    return Object.keys(cart)
      .map(id => {
        const producto = findProduct(id);
        if (!producto) return null;
        return {
          producto,
          cantidad: cart[id],
          subtotal: producto.precio * cart[id]
        };
      })
      .filter(Boolean);
  }

  function subtotal() {
    return lines().reduce((sum, l) => sum + l.subtotal, 0);
  }

  const ENVIO = 1990;
  const ENVIO_GRATIS_DESDE = 15000;

  function envio() {
    const sub = subtotal();
    if (sub === 0) return 0;
    return sub >= ENVIO_GRATIS_DESDE ? 0 : ENVIO;
  }

  function total() {
    return subtotal() + envio();
  }

  return {
    getCart, add, setQty, increment, decrement, remove, clear,
    count, lines, subtotal, envio, total,
    ENVIO_GRATIS_DESDE
  };
})();

function formatCLP(valor) {
  return "$" + Math.round(valor).toLocaleString("es-CL");
}

/* ---------------------------------------------------------
   RENDERIZADO EN PANTALLA
   --------------------------------------------------------- */

function caprixoRenderBadge() {
  const n = CaprixoCart.count();
  document.querySelectorAll(".cart-badge-count").forEach(el => {
    el.textContent = n;
    el.style.display = n > 0 ? "flex" : "none";
  });
}

function caprixoIconTrash() {
  return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>`;
}

function caprixoRenderOffcanvas() {
  const body = document.getElementById("cartItemsContainer");
  const summary = document.getElementById("cartSummaryContainer");
  if (!body || !summary) return;

  const lines = CaprixoCart.lines();

  if (lines.length === 0) {
    body.innerHTML = `
      <div class="cart-empty">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
        <p class="mb-1 fw-bold">Tu carro está vacío</p>
        <p class="small mb-0">Agrega pizzas, empanadas o panes desde el catálogo.</p>
      </div>`;
    summary.innerHTML = "";
    return;
  }

  body.innerHTML = lines.map(l => `
    <div class="cart-item" data-line="${l.producto.id}">
      <img src="${l.producto.img}" alt="${l.producto.nombre}">
      <div class="ci-body">
        <div class="ci-name">${l.producto.nombre}</div>
        <div class="ci-cat">${CAPRIXO_CATEGORIES[l.producto.categoria] || ""}</div>
        <div class="d-flex align-items-center justify-content-between mt-2">
          <div class="qty-control">
            <button type="button" data-action="dec" data-id="${l.producto.id}" aria-label="Disminuir cantidad">&minus;</button>
            <span class="qty-val">${l.cantidad}</span>
            <button type="button" data-action="inc" data-id="${l.producto.id}" aria-label="Aumentar cantidad">&plus;</button>
          </div>
          <span class="ci-price">${formatCLP(l.subtotal)}</span>
        </div>
      </div>
      <button type="button" class="btn-remove align-self-start" data-action="remove" data-id="${l.producto.id}" aria-label="Eliminar ${l.producto.nombre} del carro">
        ${caprixoIconTrash()}
      </button>
    </div>
  `).join("");

  const sub = CaprixoCart.subtotal();
  const env = CaprixoCart.envio();
  const tot = CaprixoCart.total();
  const faltaParaEnvio = CaprixoCart.ENVIO_GRATIS_DESDE - sub;

  summary.innerHTML = `
    <div class="cart-summary">
      ${faltaParaEnvio > 0
        ? `<p class="small text-verde fw-bold mb-3">Agrega ${formatCLP(faltaParaEnvio)} más y el envío es gratis 🎉</p>`
        : `<p class="small text-verde fw-bold mb-3">¡Tienes envío gratis! 🎉</p>`}
      <div class="row-line"><span>Subtotal</span><span>${formatCLP(sub)}</span></div>
      <div class="row-line"><span>Envío</span><span>${env === 0 ? "Gratis" : formatCLP(env)}</span></div>
      <div class="row-total"><span>Total</span><span>${formatCLP(tot)}</span></div>
      <div class="d-grid gap-2">
        <button type="button" class="btn-rojo" id="btnPagarOffcanvas">Pagar ahora</button>
        <a href="carrito.html" class="btn-outline-verde text-center">Ver detalle del carro</a>
      </div>
    </div>
  `;
}

function caprixoRefreshAll() {
  caprixoRenderBadge();
  caprixoRenderOffcanvas();
  if (typeof caprixoRenderCartPage === "function") {
    caprixoRenderCartPage();
  }
}

/* ---------------------------------------------------------
   CONFIRMACIÓN DE PAGO (simulada)
   --------------------------------------------------------- */
function caprixoPagar() {
  if (CaprixoCart.count() === 0) return;

  const total = CaprixoCart.total();
  const numeroOrden = "CX-" + Math.floor(100000 + Math.random() * 899999);

  const totalEl = document.getElementById("modalPagoTotal");
  const ordenEl = document.getElementById("modalPagoOrden");
  if (totalEl) totalEl.textContent = formatCLP(total);
  if (ordenEl) ordenEl.textContent = numeroOrden;

  const modalEl = document.getElementById("modalPagoExitoso");
  if (modalEl && window.bootstrap) {
    const modal = new bootstrap.Modal(modalEl);
    modal.show();
  } else {
    alert("¡Pago simulado con éxito! Orden " + numeroOrden + " por " + formatCLP(total));
  }

  CaprixoCart.clear();

  const offcanvasEl = document.getElementById("offcanvasCarrito");
  if (offcanvasEl && window.bootstrap) {
    const instance = bootstrap.Offcanvas.getInstance(offcanvasEl);
    if (instance) instance.hide();
  }
}

/* ---------------------------------------------------------
   DELEGACIÓN DE EVENTOS (funciona en toda la página,
   incluso con contenido agregado dinámicamente)
   --------------------------------------------------------- */
document.addEventListener("click", function (e) {
  const addBtn = e.target.closest("[data-add-to-cart]");
  if (addBtn) {
    const id = addBtn.getAttribute("data-add-to-cart");
    CaprixoCart.add(id, 1);
    addBtn.classList.add("added-flash");
    const original = addBtn.innerHTML;
    addBtn.disabled = true;
    addBtn.innerHTML = "Agregado ✓";
    setTimeout(() => { addBtn.disabled = false; addBtn.innerHTML = original; }, 900);
    return;
  }

  const qtyBtn = e.target.closest("[data-action][data-id]");
  if (qtyBtn) {
    const id = qtyBtn.getAttribute("data-id");
    const action = qtyBtn.getAttribute("data-action");
    if (action === "inc") CaprixoCart.increment(id);
    if (action === "dec") CaprixoCart.decrement(id);
    if (action === "remove") CaprixoCart.remove(id);
    return;
  }

  if (e.target.closest("#btnPagarOffcanvas") || e.target.closest("#btnPagarCarrito")) {
    caprixoPagar();
    return;
  }

  if (e.target.closest("#btnVaciarCarrito")) {
    CaprixoCart.clear();
    return;
  }
});

document.addEventListener("caprixo:cart-updated", caprixoRefreshAll);
document.addEventListener("DOMContentLoaded", caprixoRefreshAll);
window.addEventListener("storage", function (e) {
  if (e.key === CAPRIXO_STORAGE_KEY) caprixoRefreshAll();
});
