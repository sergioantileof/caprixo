<?php

return [
    // Código de país para normalizar celulares chilenos (9XXXXXXXX → 569XXXXXXXX)
    'pais' => '56',

    'email' => [
        'remitente_email'  => env('COM_EMAIL_REMITENTE', 'contacto@caprixo.cl'),
        'remitente_nombre' => env('COM_EMAIL_NOMBRE', 'Caprixo'),
        'por_segundo'      => 10, // ritmo de envío masivo
    ],

    'brevo' => [
        'api_key'       => env('BREVO_API_KEY'),
        'url'           => 'https://api.brevo.com/v3',
        'webhook_token' => env('BREVO_WEBHOOK_TOKEN'), // va en la URL del webhook: ?token=...
    ],

    'whatsapp' => [
        'token'           => env('WHATSAPP_TOKEN'),            // token permanente (usuario del sistema)
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'waba_id'         => env('WHATSAPP_WABA_ID'),
        'app_secret'      => env('WHATSAPP_APP_SECRET'),       // firma X-Hub-Signature-256
        'verify_token'    => env('WHATSAPP_VERIFY_TOKEN'),     // lo inventas tú; se pega en Meta
        'version'         => env('WHATSAPP_API_VERSION', 'v23.0'),
        'idioma'          => env('WHATSAPP_IDIOMA', 'es_CL'),
        'por_segundo'     => 5,
    ],

    // Palabras con las que un cliente pide no recibir más mensajes por WhatsApp
    'palabras_baja' => ['stop', 'baja', 'cancelar suscripcion', 'no quiero mas mensajes', 'desuscribir'],

    // Estados de pedido que cuentan como compra (para filtros de campañas)
    'pedidos_confirmados' => [5, 6, 7, 8],
];
