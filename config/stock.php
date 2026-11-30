<?php

return [
    /*
    | Estados (tabla estados) que cuentan para el stock.
    | compras_estados: compras de compras_encabezados que ya ingresaron mercadería.
    | ventas_estados:  pedidos de pedido_encabezados que ya descuentan mercadería.
    */
    'compras_estados' => [4, 8],       // 4 recibido, 8 pagado
    'ventas_estados'  => [5, 6, 7, 8], // 5 en proceso, 6 en despacho, 7 entregado, 8 pagado
];
