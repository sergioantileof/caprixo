<?php

return [
    /*
    | Transcripción de facturas con Claude (visión). La clave va en .env: ANTHROPIC_API_KEY=...
    | Modelo recomendado: uno con buena lectura de imágenes (claude-sonnet-5-5 o claude-opus-5-5).
    */
    'api_key'  => env('ANTHROPIC_API_KEY'),
    'api_url'  => env('ANTHROPIC_API_URL', 'https://api.anthropic.com/v1/messages'),
    'modelo'   => env('FACTURAS_MODELO', 'claude-sonnet-5-5'),
    'timeout'  => 120,           // segundos por llamada
    'max_tokens' => 8192,

    // Archivos (disco privado: nunca públicos). Se sirven por una ruta autenticada.
    'disco'    => env('FACTURAS_DISCO', 'local'),
    'carpeta'  => 'facturas',
    'max_mb'   => 12,
    'max_lado' => 2200,          // px del lado mayor al enviar la imagen a la IA
    'max_por_lote' => 40,        // archivos por subida

    // RUT de la empresa receptora: sirve para detectar si la IA confundió proveedor y cliente
    'rut_empresa' => env('FACTURAS_RUT_EMPRESA', '78507541-2'),

    // Cola
    'intentos'      => 3,
    'atascada_min'  => 10,       // minutos en "procesando" para considerarla atascada

    // Estados (tabla estados) de la compra al aprobar
    'estado_con_stock' => 8,     // pagado: entra al stock
    'estado_sin_stock' => 3,     // pendiente: queda registrada, no mueve stock
    'iva' => 0.19,
    'tolerancia' => 3,           // $ de diferencia aceptada por redondeos (por documento y por línea)
    'similitud_minima' => 0.55,  // sugerencia automática de ítem
];
