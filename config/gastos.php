<?php

/**
 * Conexión con la plataforma App Gastos (repositorio sergioantileof/gastos).
 *
 * .env:
 *   GASTOS_API_URL=https://gastos.midominio.cl          (sin barra final; se usa /api/integracion/...)
 *   GASTOS_API_TOKEN=<mismo valor que INTEGRACION_API_TOKEN en App Gastos>
 *   GASTOS_ACCION=ingresar|omitir                        (opción marcada por defecto al aprobar una factura)
 *   GASTOS_TIPO_GASTO_ID= GASTOS_CATEGORIA_ID= GASTOS_MEDIO_PAGO_ID=   (selección inicial; opcionales)
 */
return [
    'activo'  => (bool) env('GASTOS_ACTIVO', true),
    'url'     => rtrim((string) env('GASTOS_API_URL', ''), '/'),
    'token'   => env('GASTOS_API_TOKEN'),
    'timeout' => 15,

    'accion_defecto' => in_array(env('GASTOS_ACCION'), ['ingresar', 'omitir'], true) ? env('GASTOS_ACCION') : 'ingresar',
    'defecto' => [
        'tipo_gasto_id'      => env('GASTOS_TIPO_GASTO_ID'),
        'categoria_gasto_id' => env('GASTOS_CATEGORIA_ID'),
        'medio_pago_id'      => env('GASTOS_MEDIO_PAGO_ID'),
    ],
];
