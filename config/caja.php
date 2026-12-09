<?php

return [
    // Nombre que aparece en los comprobantes y reportes PDF
    'negocio' => env('CAJA_NEGOCIO', 'Caprixo'),

    // Estados (tabla estados) que usa el sistema de caja
    'estado_pagado'  => 8,   // venta cobrada
    'estado_anulado' => 10,  // venta anulada

    // Medios de pago que se cuadran por separado (los demás que aparezcan en ventas se agregan solos)
    'medios' => [
        'efectivo'      => 'Efectivo',
        'debito'        => 'Débito',
        'credito'       => 'Crédito',
        'transferencia' => 'Transferencia',
    ],

    // Denominaciones de monedas y billetes de curso legal en Chile (para el conteo de efectivo en el cierre)
    'denominaciones' => [
        ['valor' => 10,    'tipo' => 'Moneda'],
        ['valor' => 50,    'tipo' => 'Moneda'],
        ['valor' => 100,   'tipo' => 'Moneda'],
        ['valor' => 500,   'tipo' => 'Moneda'],
        ['valor' => 1000,  'tipo' => 'Billete'],
        ['valor' => 2000,  'tipo' => 'Billete'],
        ['valor' => 5000,  'tipo' => 'Billete'],
        ['valor' => 10000, 'tipo' => 'Billete'],
        ['valor' => 20000, 'tipo' => 'Billete'],
    ],

    // Tipos de movimiento de efectivo
    'movimientos' => [
        'retiro'  => 'Retiro de efectivo',
        'gasto'   => 'Gasto menor',
        'ingreso' => 'Ingreso de efectivo',
    ],

    // Motivos sugeridos para un retiro
    'motivos_retiro' => ['Resguardo (caja fuerte)', 'Depósito en banco', 'Pago a proveedor', 'Retiro del dueño', 'Otro'],

    // Cajas por página en el listado
    'por_pagina' => 15,
];
