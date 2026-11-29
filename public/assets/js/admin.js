/* =========================================================
   CAPRIXO ADMIN — Datos y utilidades del panel
   Simula lo que en Laravel 13 sería la capa de API/Eloquent:
   AdminProductos, AdminPedidos y AdminClientes exponen
   getAll/add/update/remove. Aquí persisten en localStorage
   como demostración; en producción serían llamadas fetch()
   a rutas /admin/api/... protegidas por autenticación.
   ========================================================= */

const ADMIN_ESTADOS = {
  pendiente:    { label: "Pendiente de pago", clase: "badge-pendiente" },
  pagado:       { label: "Pagado",            clase: "badge-pagado" },
  preparacion:  { label: "En preparación",    clase: "badge-preparacion" },
  despacho:     { label: "En despacho",       clase: "badge-despacho" },
  entregado:    { label: "Entregado",         clase: "badge-entregado" },
  cancelado:    { label: "Cancelado",         clase: "badge-cancelado" },
  rechazado:    { label: "Pago rechazado",    clase: "badge-rechazado" }
};

function adminFormatFecha(iso) {
  try {
    return new Date(iso).toLocaleString("es-CL", { day: "2-digit", month: "2-digit", year: "numeric", hour: "2-digit", minute: "2-digit" });
  } catch (e) {
    return "--";
  }
}
function adminFormatFechaCorta(iso) {
  try {
    return new Date(iso).toLocaleDateString("es-CL", { day: "2-digit", month: "2-digit", year: "numeric" });
  } catch (e) {
    return "--";
  }
}

/* ---------------------------------------------------------
   PRODUCTOS — overlay sobre CAPRIXO_PRODUCTS (products.js)
   --------------------------------------------------------- */
const AdminProductos = (function () {
  const KEY = "caprixo_admin_productos_overlay";

  function overlay() {
    try {
      const raw = localStorage.getItem(KEY);
      return raw ? JSON.parse(raw) : { agregados: [], editados: {}, eliminados: [] };
    } catch (e) {
      return { agregados: [], editados: {}, eliminados: [] };
    }
  }
  function guardar(ov) {
    localStorage.setItem(KEY, JSON.stringify(ov));
  }

  function getAll() {
    const ov = overlay();
    const base = (typeof CAPRIXO_PRODUCTS !== "undefined" ? CAPRIXO_PRODUCTS : []);
    const combinados = base.concat(ov.agregados).map(function (p) {
      return ov.editados[p.id] ? Object.assign({}, p, ov.editados[p.id]) : p;
    });
    return combinados.filter(function (p) { return ov.eliminados.indexOf(p.id) === -1; });
  }

  function getById(id) {
    return getAll().find(function (p) { return p.id === id; }) || null;
  }

  function add(producto) {
    const ov = overlay();
    producto.id = "prod-" + Date.now().toString(36);
    ov.agregados.push(producto);
    guardar(ov);
    return producto;
  }

  function update(id, cambios) {
    const ov = overlay();
    const idxAgregado = ov.agregados.findIndex(function (p) { return p.id === id; });
    if (idxAgregado > -1) {
      ov.agregados[idxAgregado] = Object.assign({}, ov.agregados[idxAgregado], cambios);
    } else {
      ov.editados[id] = Object.assign({}, ov.editados[id] || {}, cambios);
    }
    guardar(ov);
  }

  function remove(id) {
    const ov = overlay();
    ov.agregados = ov.agregados.filter(function (p) { return p.id !== id; });
    if (ov.eliminados.indexOf(id) === -1) ov.eliminados.push(id);
    guardar(ov);
  }

  return { getAll: getAll, getById: getById, add: add, update: update, remove: remove };
})();

/* ---------------------------------------------------------
   CLIENTES — set demo + CRUD persistido en localStorage
   --------------------------------------------------------- */
const AdminClientes = (function () {
  const KEY = "caprixo_admin_clientes";

  const SEED_BASE = [
    { id: "cli-1", nombre: "Camila", apellido: "Rojas",    email: "camila.rojas@ejemplo.cl",  telefono: "+56 9 8811 2233", direccion: "Los Aromos 245",        comuna: "Quilicura",     diasAtras: 186 },
    { id: "cli-2", nombre: "Matías", apellido: "Fuentes",  email: "matias.fuentes@ejemplo.cl", telefono: "+56 9 7722 3344", direccion: "Pasaje Los Boldos 89",  comuna: "Huechuraba",    diasAtras: 168 },
    { id: "cli-3", nombre: "Valentina", apellido: "Soto",  email: "valentina.soto@ejemplo.cl", telefono: "+56 9 6633 4455", direccion: "Av. Recoleta 1560",     comuna: "Recoleta",      diasAtras: 150 },
    { id: "cli-4", nombre: "Diego",  apellido: "Muñoz",    email: "diego.munoz@ejemplo.cl",    telefono: "+56 9 5544 6677", direccion: "Los Copihues 402",      comuna: "Conchalí",      diasAtras: 132 },
    { id: "cli-5", nombre: "Antonia", apellido: "Pérez",   email: "antonia.perez@ejemplo.cl",  telefono: "+56 9 4433 7788", direccion: "Camino Renca 3120",     comuna: "Renca",         diasAtras: 108 },
    { id: "cli-6", nombre: "Benjamín", apellido: "Carrasco", email: "benjamin.carrasco@ejemplo.cl", telefono: "+56 9 3322 8899", direccion: "Independencia 780", comuna: "Independencia", diasAtras: 86 },
    { id: "cli-7", nombre: "Florencia", apellido: "Vega",  email: "florencia.vega@ejemplo.cl", telefono: "+56 9 2211 9900", direccion: "Pudahuel Sur 55",       comuna: "Pudahuel",      diasAtras: 63 },
    { id: "cli-8", nombre: "Tomás",  apellido: "Bravo",    email: "tomas.bravo@ejemplo.cl",    telefono: "+56 9 1100 2211", direccion: "Los Nogales 1187",      comuna: "Quilicura",     diasAtras: 41 },
    { id: "cli-9", nombre: "Isidora", apellido: "Reyes",   email: "isidora.reyes@ejemplo.cl",  telefono: "+56 9 9988 1122", direccion: "El Cortijo 230",        comuna: "Quilicura",     diasAtras: 18 },
    { id: "cli-10", nombre: "Joaquín", apellido: "Silva",  email: "joaquin.silva@ejemplo.cl",  telefono: "+56 9 8877 3344", direccion: "Santa Clara 90",        comuna: "Huechuraba",    diasAtras: 9 },
    { id: "cli-11", nombre: "Emilia", apellido: "Torres",  email: "emilia.torres@ejemplo.cl",  telefono: "+56 9 7766 5544", direccion: "Los Álamos 310",        comuna: "Quilicura",     diasAtras: 4 },
    { id: "cli-12", nombre: "Vicente", apellido: "Herrera", email: "vicente.herrera@ejemplo.cl", telefono: "+56 9 6655 4433", direccion: "Av. Huechuraba 88",   comuna: "Huechuraba",    diasAtras: 1 }
  ];
  const SEED = SEED_BASE.map(function (c) {
    const copia = Object.assign({}, c);
    copia.fechaRegistro = new Date(Date.now() - c.diasAtras * 24 * 3600 * 1000).toISOString();
    delete copia.diasAtras;
    return copia;
  });

  function seedSiVacio() {
    if (!localStorage.getItem(KEY)) {
      localStorage.setItem(KEY, JSON.stringify(SEED));
    }
  }

  function getAll() {
    seedSiVacio();
    try {
      return JSON.parse(localStorage.getItem(KEY)) || [];
    } catch (e) {
      return [];
    }
  }
  function guardarTodos(lista) {
    localStorage.setItem(KEY, JSON.stringify(lista));
  }

  function getById(id) {
    return getAll().find(function (c) { return c.id === id; }) || null;
  }

  function add(cliente) {
    const lista = getAll();
    cliente.id = "cli-" + Date.now().toString(36);
    cliente.fechaRegistro = new Date().toISOString();
    lista.unshift(cliente);
    guardarTodos(lista);
    return cliente;
  }

  function update(id, cambios) {
    const lista = getAll().map(function (c) {
      return c.id === id ? Object.assign({}, c, cambios) : c;
    });
    guardarTodos(lista);
  }

  function remove(id) {
    guardarTodos(getAll().filter(function (c) { return c.id !== id; }));
  }

  return { getAll: getAll, getById: getById, add: add, update: update, remove: remove };
})();

/* ---------------------------------------------------------
   PEDIDOS — set demo + fusión con el último pedido real
   generado desde el checkout público (CaprixoPedido)
   --------------------------------------------------------- */
const AdminPedidos = (function () {
  const KEY = "caprixo_admin_pedidos";

  function itemsDemo(lista) {
    return lista.map(function (it) { return { id: it[0], nombre: it[1], cantidad: it[2], precio: it[3], subtotal: it[2] * it[3] }; });
  }

  function construirSeed() {
    const clientes = [
      { nombre: "Camila", apellido: "Rojas", email: "camila.rojas@ejemplo.cl", telefono: "+56 9 8811 2233" },
      { nombre: "Matías", apellido: "Fuentes", email: "matias.fuentes@ejemplo.cl", telefono: "+56 9 7722 3344" },
      { nombre: "Valentina", apellido: "Soto", email: "valentina.soto@ejemplo.cl", telefono: "+56 9 6633 4455" },
      { nombre: "Diego", apellido: "Muñoz", email: "diego.munoz@ejemplo.cl", telefono: "+56 9 5544 6677" },
      { nombre: "Antonia", apellido: "Pérez", email: "antonia.perez@ejemplo.cl", telefono: "+56 9 4433 7788" },
      { nombre: "Benjamín", apellido: "Carrasco", email: "benjamin.carrasco@ejemplo.cl", telefono: "+56 9 3322 8899" },
      { nombre: "Florencia", apellido: "Vega", email: "florencia.vega@ejemplo.cl", telefono: "+56 9 2211 9900" },
      { nombre: "Tomás", apellido: "Bravo", email: "tomas.bravo@ejemplo.cl", telefono: "+56 9 1100 2211" }
    ];
    const comunas = ["Quilicura", "Huechuraba", "Recoleta", "Conchalí", "Renca", "Independencia", "Pudahuel"];
    const estados = ["pagado", "preparacion", "despacho", "entregado", "entregado", "pendiente", "cancelado", "rechazado", "pagado", "entregado"];
    const medios = ["webpay", "webpay", "webpay", "transferencia", "webpay", "transferencia", "webpay", "webpay", "transferencia", "webpay"];
    const catalogo = [
      ["p1", "Pizza Napolitana", 9990], ["p2", "Pizza Romana", 10990], ["p3", "Pizza Americana", 9490], ["p4", "Pizza Al Molde", 11490],
      ["e1", "Empanada Pino Tradicional", 1690], ["e4", "Empanada de Queso", 1590], ["f3", "Empanada Frita Queso Camarón", 2190],
      ["b1", "Pan Amasado", 2490], ["b2", "Chiabatta", 2890]
    ];

    const pedidos = [];
    for (let i = 0; i < 22; i++) {
      const cliente = clientes[i % clientes.length];
      const nItems = 1 + (i % 3);
      const items = [];
      for (let j = 0; j < nItems; j++) {
        const prod = catalogo[(i + j * 2) % catalogo.length];
        const cantidad = 1 + ((i + j) % 3);
        items.push([prod[0], prod[1], cantidad, prod[2]]);
      }
      const itemsFinal = itemsDemo(items);
      const subtotal = itemsFinal.reduce(function (s, it) { return s + it.subtotal; }, 0);
      const envio = subtotal >= 15000 ? 0 : 1990;
      const diasAtras = i * 1.3;
      const fecha = new Date(Date.now() - diasAtras * 24 * 3600 * 1000);
      const estado = estados[i % estados.length];
      const medioPago = medios[i % medios.length];

      pedidos.push({
        numeroOrden: "CX-" + (300000 + i * 137),
        fecha: fecha.toISOString(),
        cliente: cliente,
        tipoEntrega: i % 5 === 0 ? "retiro" : "domicilio",
        direccion: i % 5 === 0 ? null : {
          direccion: "Los Aromos " + (100 + i * 7),
          depto: "",
          comuna: comunas[i % comunas.length],
          region: "Metropolitana de Santiago",
          indicaciones: ""
        },
        medioPago: medioPago,
        estado: (medioPago === "transferencia" && estado === "rechazado") ? "pendiente" : estado,
        items: itemsFinal,
        subtotal: subtotal,
        envio: envio,
        total: subtotal + envio
      });
    }
    return pedidos;
  }

  function seedSiVacio() {
    if (!localStorage.getItem(KEY)) {
      localStorage.setItem(KEY, JSON.stringify(construirSeed()));
    }
  }

  function fusionarPedidoReal(lista) {
    if (typeof CaprixoPedido === "undefined") return lista;
    const real = CaprixoPedido.obtener();
    if (!real) return lista;
    const yaExiste = lista.some(function (p) { return p.numeroOrden === real.numeroOrden; });
    return yaExiste ? lista : [real].concat(lista);
  }

  function getAll() {
    seedSiVacio();
    let lista;
    try {
      lista = JSON.parse(localStorage.getItem(KEY)) || [];
    } catch (e) {
      lista = [];
    }
    lista = fusionarPedidoReal(lista);
    return lista.sort(function (a, b) { return new Date(b.fecha) - new Date(a.fecha); });
  }

  function guardarTodos(lista) {
    localStorage.setItem(KEY, JSON.stringify(lista));
  }

  function getByOrden(numeroOrden) {
    return getAll().find(function (p) { return p.numeroOrden === numeroOrden; }) || null;
  }

  function actualizarEstado(numeroOrden, nuevoEstado) {
    seedSiVacio();
    let lista;
    try { lista = JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { lista = []; }
    let encontrado = false;
    lista = lista.map(function (p) {
      if (p.numeroOrden === numeroOrden) { encontrado = true; return Object.assign({}, p, { estado: nuevoEstado }); }
      return p;
    });
    if (!encontrado && typeof CaprixoPedido !== "undefined") {
      const real = CaprixoPedido.obtener();
      if (real && real.numeroOrden === numeroOrden) {
        CaprixoPedido.guardar(Object.assign({}, real, { estado: nuevoEstado }));
      }
    }
    guardarTodos(lista);
  }

  return { getAll: getAll, getByOrden: getByOrden, actualizarEstado: actualizarEstado };
})();

/* ---------------------------------------------------------
   UI: sidebar móvil, toasts y confirmación
   --------------------------------------------------------- */
document.addEventListener("DOMContentLoaded", function () {
  const sidebar = document.getElementById("adminSidebar");
  const backdrop = document.getElementById("adminSidebarBackdrop");
  const toggle = document.getElementById("adminSidebarToggle");
  if (toggle && sidebar && backdrop) {
    toggle.addEventListener("click", function () {
      sidebar.classList.toggle("open");
      backdrop.classList.toggle("open");
    });
    backdrop.addEventListener("click", function () {
      sidebar.classList.remove("open");
      backdrop.classList.remove("open");
    });
  }
});

function adminToast(mensaje, tipo) {
  let container = document.querySelector(".admin-toast-container");
  if (!container) {
    container = document.createElement("div");
    container.className = "admin-toast-container";
    document.body.appendChild(container);
  }
  const id = "toast-" + Date.now();
  const colorClass = tipo === "error" ? "text-danger" : "text-success";
  const el = document.createElement("div");
  el.className = "toast align-items-center border-0 shadow";
  el.id = id;
  el.setAttribute("role", "status");
  el.innerHTML = `
    <div class="d-flex">
      <div class="toast-body fw-bold ${colorClass}">${mensaje}</div>
      <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>`;
  container.appendChild(el);
  const toast = new bootstrap.Toast(el, { delay: 2600 });
  toast.show();
  el.addEventListener("hidden.bs.toast", function () { el.remove(); });
}

let adminConfirmCallback = null;
function adminConfirm(mensaje, onConfirm) {
  const modalEl = document.getElementById("adminModalConfirmar");
  if (!modalEl) { if (window.confirm(mensaje)) onConfirm(); return; }
  document.getElementById("adminConfirmarTexto").textContent = mensaje;
  adminConfirmCallback = onConfirm;
  new bootstrap.Modal(modalEl).show();
}
document.addEventListener("DOMContentLoaded", function () {
  const btn = document.getElementById("adminConfirmarBtn");
  if (btn) {
    btn.addEventListener("click", function () {
      const modalEl = document.getElementById("adminModalConfirmar");
      const instance = bootstrap.Modal.getInstance(modalEl);
      if (instance) instance.hide();
      if (adminConfirmCallback) { adminConfirmCallback(); adminConfirmCallback = null; }
    });
  }
});
