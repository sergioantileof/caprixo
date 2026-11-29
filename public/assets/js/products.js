/* =========================================================
   CAPRIXO — Catálogo de productos
   Fuente única de datos: catálogo, home, carrito y la página
   de detalle de producto (producto.html) leen desde aquí.
   ========================================================= */

const CAPRIXO_CATEGORIES = {
  "pizzas": "Pizzas",
  "empanadas-horno": "Empanadas al Horno",
  "empanadas-fritas": "Empanadas Fritas",
  "panes": "Panes"
};

const CAPRIXO_PRODUCTS = [
  {
    id: "p1",
    categoria: "pizzas",
    nombre: "Pizza Napolitana",
    descripcion: "Tomate confitado, mozzarella, albahaca fresca y un hilo de oliva. Horneada en horno de piedra.",
    precio: 9990,
    img: "https://images.unsplash.com/photo-1595708684082-a173bb3a06c5?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1595708684082-a173bb3a06c5?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1615719413546-198b25453f85?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1593504049359-74330189a345?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Tamaño", valor: "Familiar, 32 cm de diámetro" }, { etiqueta: "Masa", valor: "Napolitana, borde alto y esponjoso" }, { etiqueta: "Cocción", valor: "Horno de piedra a leña" }, { etiqueta: "Porciones", valor: "6 a 8 porciones" }, { etiqueta: "Ingredientes principales", valor: "Tomate, mozzarella, albahaca, aceite de oliva" }, { etiqueta: "Alérgenos", valor: "Contiene gluten y lácteos" }],
    caracteristicas: ["Masa madre fermentada 18 horas", "Horneada a más de 400°C para un borde ligero y aireado", "Ingredientes frescos preparados el mismo día"]
  },
  {
    id: "p2",
    categoria: "pizzas",
    nombre: "Pizza Romana",
    descripcion: "Masa fina y crocante, orégano, mozzarella y salame picante al estilo romano.",
    precio: 10990,
    img: "https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1544982503-9f984c14501a?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1541745537411-b8046dc6d66c?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Tamaño", valor: "Familiar, 32 cm de diámetro" }, { etiqueta: "Masa", valor: "Romana, fina y crocante" }, { etiqueta: "Cocción", valor: "Horno de piedra a leña" }, { etiqueta: "Porciones", valor: "6 a 8 porciones" }, { etiqueta: "Ingredientes principales", valor: "Salame picante, mozzarella, orégano" }, { etiqueta: "Alérgenos", valor: "Contiene gluten y lácteos" }],
    caracteristicas: ["Masa estirada a mano, sin borde relleno", "Salame picante importado", "Ideal para quienes prefieren una pizza más liviana"]
  },
  {
    id: "p3",
    categoria: "pizzas",
    nombre: "Pizza Americana",
    descripcion: "Jamón, mozzarella y aceitunas: la clásica favorita de toda la familia.",
    precio: 9490,
    img: "https://images.unsplash.com/photo-1604382354936-07c5d9983bd3?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1604382354936-07c5d9983bd3?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1597715469889-dd75fe4a1765?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1546993641-097e8366bba0?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Tamaño", valor: "Familiar, 32 cm de diámetro" }, { etiqueta: "Masa", valor: "Tradicional, altura media" }, { etiqueta: "Cocción", valor: "Horno de piedra a leña" }, { etiqueta: "Porciones", valor: "6 a 8 porciones" }, { etiqueta: "Ingredientes principales", valor: "Jamón, mozzarella, aceitunas" }, { etiqueta: "Alérgenos", valor: "Contiene gluten y lácteos" }],
    caracteristicas: ["La más pedida por los niños de la casa", "Jamón artesanal en láminas", "Disponible siempre en nuestra vitrina"]
  },
  {
    id: "p4",
    categoria: "pizzas",
    nombre: "Pizza Al Molde",
    descripcion: "Masa alta y esponjosa horneada en molde, doble queso mozzarella y orégano.",
    precio: 11490,
    img: "https://images.unsplash.com/photo-1613564834361-9436948817d1?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1613564834361-9436948817d1?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1600028068383-ea11a7a101f3?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1520201163981-8cc95007dd2a?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Tamaño", valor: "Familiar, molde 30x40 cm" }, { etiqueta: "Masa", valor: "Alta y esponjosa, tipo focaccia" }, { etiqueta: "Cocción", valor: "Horneada en molde de piedra" }, { etiqueta: "Porciones", valor: "8 a 10 porciones" }, { etiqueta: "Ingredientes principales", valor: "Doble mozzarella, orégano" }, { etiqueta: "Alérgenos", valor: "Contiene gluten y lácteos" }],
    caracteristicas: ["La opción más rendidora para grupos grandes", "Doble capa de queso mozzarella", "Masa esponjosa ideal para quienes prefieren más pan"]
  },
  {
    id: "e1",
    categoria: "empanadas-horno",
    nombre: "Empanada Pino Tradicional",
    descripcion: "Carne cortada a cuchillo, cebolla caramelizada, huevo duro y aceituna. La receta de siempre.",
    precio: 1690,
    img: "https://images.unsplash.com/photo-1679310249395-ae267ae0d273?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1679310249395-ae267ae0d273?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1548228586-171fb0887ac0?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1624128082319-2210acebc3c4?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Unidad de venta", valor: "1 unidad" }, { etiqueta: "Peso aproximado", valor: "160 g" }, { etiqueta: "Cocción", valor: "Horneada" }, { etiqueta: "Relleno", valor: "Carne a cuchillo, cebolla, huevo, aceituna" }, { etiqueta: "Conservación", valor: "Consumir el mismo día, refrigerar si sobra" }, { etiqueta: "Alérgenos", valor: "Contiene gluten, huevo" }],
    caracteristicas: ["Cebolla caramelizada por más de 2 horas", "Repulgue trenzado a mano", "La receta original de Caprixo desde 1998"]
  },
  {
    id: "e2",
    categoria: "empanadas-horno",
    nombre: "Empanada Pino Champiñón",
    descripcion: "Pino de vacuno salteado con champiñones frescos, horneada hasta dorar.",
    precio: 1790,
    img: "https://images.unsplash.com/photo-1548228586-171fb0887ac0?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1548228586-171fb0887ac0?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1624128082309-35000879a89f?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1679310249395-ae267ae0d273?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Unidad de venta", valor: "1 unidad" }, { etiqueta: "Peso aproximado", valor: "165 g" }, { etiqueta: "Cocción", valor: "Horneada" }, { etiqueta: "Relleno", valor: "Pino de vacuno, champiñones salteados" }, { etiqueta: "Conservación", valor: "Consumir el mismo día, refrigerar si sobra" }, { etiqueta: "Alérgenos", valor: "Contiene gluten" }],
    caracteristicas: ["Champiñones salteados frescos a diario", "Versión con más jugo y sabor a hongo", "Favorita de quienes reservan con anticipación"]
  },
  {
    id: "e3",
    categoria: "empanadas-horno",
    nombre: "Empanada Napolitana",
    descripcion: "Tomate, mozzarella, orégano y aceitunas dentro de una masa horneada crocante.",
    precio: 1690,
    img: "https://images.unsplash.com/photo-1624128082309-35000879a89f?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1624128082309-35000879a89f?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1624128082323-beb6b8b508db?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1608039783021-6116a558f0c5?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Unidad de venta", valor: "1 unidad" }, { etiqueta: "Peso aproximado", valor: "150 g" }, { etiqueta: "Cocción", valor: "Horneada" }, { etiqueta: "Relleno", valor: "Tomate, mozzarella, orégano, aceitunas" }, { etiqueta: "Conservación", valor: "Consumir el mismo día, refrigerar si sobra" }, { etiqueta: "Alérgenos", valor: "Contiene gluten y lácteos" }],
    caracteristicas: ["Versión horneada de nuestra pizza napolitana", "Ideal para quienes no comen carne", "Se sirve bien caliente, recién salida del horno"]
  },
  {
    id: "e4",
    categoria: "empanadas-horno",
    nombre: "Empanada de Queso",
    descripcion: "Mozzarella derretida envuelta en masa dorada al horno, simple y perfecta.",
    precio: 1590,
    img: "https://images.unsplash.com/photo-1624128082323-beb6b8b508db?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1624128082323-beb6b8b508db?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1619683551918-8479aaa01a94?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1608039783021-6116a558f0c5?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Unidad de venta", valor: "1 unidad" }, { etiqueta: "Peso aproximado", valor: "140 g" }, { etiqueta: "Cocción", valor: "Horneada" }, { etiqueta: "Relleno", valor: "Mozzarella" }, { etiqueta: "Conservación", valor: "Consumir el mismo día, refrigerar si sobra" }, { etiqueta: "Alérgenos", valor: "Contiene gluten y lácteos" }],
    caracteristicas: ["La más simple y la más pedida por los niños", "Queso mozzarella 100% derretido", "Perfecta para combinar con otras empanadas"]
  },
  {
    id: "e5",
    categoria: "empanadas-horno",
    nombre: "Empanada Queso Champiñón",
    descripcion: "Combinación cremosa de queso mozzarella y champiñones salteados.",
    precio: 1790,
    img: "https://images.unsplash.com/photo-1608039783021-6116a558f0c5?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1608039783021-6116a558f0c5?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1624128082323-beb6b8b508db?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1548228586-171fb0887ac0?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Unidad de venta", valor: "1 unidad" }, { etiqueta: "Peso aproximado", valor: "155 g" }, { etiqueta: "Cocción", valor: "Horneada" }, { etiqueta: "Relleno", valor: "Mozzarella, champiñones salteados" }, { etiqueta: "Conservación", valor: "Consumir el mismo día, refrigerar si sobra" }, { etiqueta: "Alérgenos", valor: "Contiene gluten y lácteos" }],
    caracteristicas: ["Cremosa combinación de queso y hongos", "Champiñones salteados con mantequilla", "Un clásico entre las empanadas vegetarianas"]
  },
  {
    id: "f1",
    categoria: "empanadas-fritas",
    nombre: "Empanada Frita de Queso",
    descripcion: "Masa frita al momento, crocante por fuera y rellena de queso bien derretido.",
    precio: 1690,
    img: "https://images.unsplash.com/photo-1624128082319-2210acebc3c4?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1624128082319-2210acebc3c4?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1634069564622-99a828554a02?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1619683551918-8479aaa01a94?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Unidad de venta", valor: "1 unidad" }, { etiqueta: "Peso aproximado", valor: "135 g" }, { etiqueta: "Cocción", valor: "Frita al momento del pedido" }, { etiqueta: "Relleno", valor: "Mozzarella" }, { etiqueta: "Conservación", valor: "Consumir recién hecha, idealmente caliente" }, { etiqueta: "Alérgenos", valor: "Contiene gluten y lácteos" }],
    caracteristicas: ["Se fríe al momento de confirmar tu pedido", "Masa crocante, queso bien derretido", "La preferida para picar entre amigos"]
  },
  {
    id: "f2",
    categoria: "empanadas-fritas",
    nombre: "Empanada Frita Queso Champiñón",
    descripcion: "Queso mozzarella y champiñones salteados en una masa frita bien dorada.",
    precio: 1890,
    img: "https://images.unsplash.com/photo-1619683551918-8479aaa01a94?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1619683551918-8479aaa01a94?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1624128082319-2210acebc3c4?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1626004780818-2d86aa3fb60f?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Unidad de venta", valor: "1 unidad" }, { etiqueta: "Peso aproximado", valor: "145 g" }, { etiqueta: "Cocción", valor: "Frita al momento del pedido" }, { etiqueta: "Relleno", valor: "Mozzarella, champiñones salteados" }, { etiqueta: "Conservación", valor: "Consumir recién hecha, idealmente caliente" }, { etiqueta: "Alérgenos", valor: "Contiene gluten y lácteos" }],
    caracteristicas: ["Champiñones salteados justo antes de rellenar", "Combinación cremosa y crocante a la vez", "Disponible todos los días desde las 12:00"]
  },
  {
    id: "f3",
    categoria: "empanadas-fritas",
    nombre: "Empanada Frita Queso Camarón",
    descripcion: "Camarones salteados en salsa de queso, un clásico de las picadas chilenas.",
    precio: 2190,
    img: "https://images.unsplash.com/photo-1634069564622-99a828554a02?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1634069564622-99a828554a02?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1624128082319-2210acebc3c4?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1619683551918-8479aaa01a94?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Unidad de venta", valor: "1 unidad" }, { etiqueta: "Peso aproximado", valor: "150 g" }, { etiqueta: "Cocción", valor: "Frita al momento del pedido" }, { etiqueta: "Relleno", valor: "Camarones, salsa de queso mozzarella" }, { etiqueta: "Conservación", valor: "Consumir recién hecha, idealmente caliente" }, { etiqueta: "Alérgenos", valor: "Contiene gluten, lácteos y mariscos" }],
    caracteristicas: ["Camarones salteados con ajo y salsa de queso", "La favorita para las picadas de fin de semana", "Disponibilidad sujeta a stock diario de camarones"]
  },
  {
    id: "f4",
    categoria: "empanadas-fritas",
    nombre: "Empanada Frita Queso Choclo",
    descripcion: "Cremoso choclo con queso derretido: el equilibrio perfecto entre dulce y salado.",
    precio: 1890,
    img: "https://images.unsplash.com/photo-1626004780818-2d86aa3fb60f?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1626004780818-2d86aa3fb60f?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1634069564622-99a828554a02?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1624128082319-2210acebc3c4?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Unidad de venta", valor: "1 unidad" }, { etiqueta: "Peso aproximado", valor: "150 g" }, { etiqueta: "Cocción", valor: "Frita al momento del pedido" }, { etiqueta: "Relleno", valor: "Crema de choclo, mozzarella" }, { etiqueta: "Conservación", valor: "Consumir recién hecha, idealmente caliente" }, { etiqueta: "Alérgenos", valor: "Contiene gluten y lácteos" }],
    caracteristicas: ["Choclo cremoso preparado en casa", "Equilibrio entre dulce y salado", "Una alternativa distinta a las empanadas tradicionales"]
  },
  {
    id: "b1",
    categoria: "panes",
    nombre: "Pan Amasado",
    descripcion: "Pan casero tradicional horneado en piedra. Bolsa de 6 unidades, ideal para el once.",
    precio: 2490,
    img: "https://images.unsplash.com/photo-1667113227378-f4fe9f7cd468?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1667113227378-f4fe9f7cd468?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1667113227259-6d3d1d9a779f?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1646314230198-e27c375e1a2a?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Presentación", valor: "Bolsa de 6 unidades" }, { etiqueta: "Peso aproximado", valor: "600 g por bolsa" }, { etiqueta: "Cocción", valor: "Horneado en piedra" }, { etiqueta: "Ingredientes principales", valor: "Harina, manteca, sal, levadura" }, { etiqueta: "Conservación", valor: "Consumir dentro de 3 días, guardar en lugar seco" }, { etiqueta: "Alérgenos", valor: "Contiene gluten" }],
    caracteristicas: ["Receta tradicional chilena, sin conservantes", "Horneado todas las mañanas", "Ideal para acompañar con palta, queso o mermelada"]
  },
  {
    id: "b2",
    categoria: "panes",
    nombre: "Chiabatta",
    descripcion: "Pan italiano de corteza crocante y miga alveolada, horneado a diario.",
    precio: 2890,
    img: "https://images.unsplash.com/photo-1667113227259-6d3d1d9a779f?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1667113227259-6d3d1d9a779f?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1667113227378-f4fe9f7cd468?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1609525313344-a56b96f20718?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Presentación", valor: "1 unidad, aprox. 350 g" }, { etiqueta: "Peso aproximado", valor: "350 g" }, { etiqueta: "Cocción", valor: "Horneado en piedra, alta hidratación" }, { etiqueta: "Ingredientes principales", valor: "Harina, agua, sal, masa madre" }, { etiqueta: "Conservación", valor: "Consumir dentro de 2 días, guardar en lugar seco" }, { etiqueta: "Alérgenos", valor: "Contiene gluten" }],
    caracteristicas: ["Fermentación lenta de 24 horas", "Corteza crocante y miga bien alveolada", "Ideal para sándwiches o para acompañar quesos"]
  },
  {
    id: "b3",
    categoria: "panes",
    nombre: "Pan Hamburguesa",
    descripcion: "Pan brioche suave y ligeramente dulce, ideal para tus sándwiches. Bolsa de 4 unidades.",
    precio: 2190,
    img: "https://images.unsplash.com/photo-1609525313344-a56b96f20718?auto=format&fit=crop&w=900&q=80",
    galeria: ["https://images.unsplash.com/photo-1609525313344-a56b96f20718?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1646314230198-e27c375e1a2a?auto=format&fit=crop&w=1000&q=80", "https://images.unsplash.com/photo-1667113227378-f4fe9f7cd468?auto=format&fit=crop&w=1000&q=80"],
    atributos: [{ etiqueta: "Presentación", valor: "Bolsa de 4 unidades" }, { etiqueta: "Peso aproximado", valor: "80 g por unidad" }, { etiqueta: "Cocción", valor: "Horneado tradicional" }, { etiqueta: "Ingredientes principales", valor: "Harina, huevo, mantequilla, leche" }, { etiqueta: "Conservación", valor: "Consumir dentro de 3 días, guardar en lugar seco" }, { etiqueta: "Alérgenos", valor: "Contiene gluten, huevo y lácteos" }],
    caracteristicas: ["Textura suave tipo brioche", "Ligeramente dulce, ideal para carnes y hamburguesas", "Se tuesta muy bien en sartén o parrilla"]
  }
];
