<?php

/**
 * Integración con Haulmer (máquinas POS). La clave de la API se lee desde config('services.haulmer.x_api_key').
 *
 * .env:
 *   HAULMER_SERIES="6010B2325A2005293:POS Mostrador,OTRA_SERIE:POS Salón"   (serie[:nombre], separadas por coma)
 *   HAULMER_HORA_INICIO=07:30   HAULMER_HORA_FIN=21:30   (valores iniciales; luego se cambian desde la pantalla)
 */

$series = [];
foreach (explode(',', (string) env('HAULMER_SERIES', '6010B2325A2005293')) as $par) {
    $par = trim($par);
    if ($par === '') {
        continue;
    }
    [$serie, $alias] = array_pad(explode(':', $par, 2), 2, null);
    $series[trim($serie)] = trim((string) $alias) !== '' ? trim($alias) : 'POS ' . (count($series) + 1);
}

return [
    'url'        => rtrim((string) env('HAULMER_URL', 'https://integrations.payment.haulmer.com'), '/'),
    'series'     => $series,      // [número de serie => nombre de la máquina]
    // Zona horaria en que la API entrega paymentDataTime cuando no indica zona (se convierte a la hora local de la app).
    // Por defecto = hora de Chile, es decir, SIN conversión, hasta confirmar con haulmer:reparar --duplicados qué entrega la API
    'zona_api'   => env('HAULMER_ZONA_API', 'America/Santiago'),
    'page_size'  => 20,           // máximo que permite la API
    'timeout'    => 30,
    'max_dias_consulta' => 28,    // la API no acepta rangos mayores a un mes

    // Cada ejecución del proceso vuelve a leer estos días hacia atrás (captura abonos y cambios de estado)
    'ventana_dias' => 2,

    // Valores iniciales del horario del proceso (editables en la pantalla; quedan guardados en la base de datos)
    'horario' => [
        'activo' => true,
        'inicio' => env('HAULMER_HORA_INICIO', '07:30'),
        'fin'    => env('HAULMER_HORA_FIN', '21:30'),
        'dias'   => [1, 2, 3, 4, 5, 6, 7],   // 1 = lunes … 7 = domingo
    ],

    'conciliacion' => [
        'ventana_minutos' => 30,   // diferencia máxima entre la hora de la venta en caja y la del POS
        'dias_atras'      => 7,    // el proceso intenta conciliar las pendientes de los últimos días
    ],

    // Campo de la transacción que se guarda como folio del documento (admite notación con puntos: extraData.folio)
    // Si el medio de pago de la venta en caja difiere del cobrado en el POS, el POS manda:
    // se actualiza pedido_encabezados.medio_pago y pagos.medio_pago al conciliar.
    'corregir_medio' => (bool) env('HAULMER_CORREGIR_MEDIO', true),

    'folio_campo'    => env('HAULMER_FOLIO_CAMPO', 'sequenceNumber'),
    'documento_tipo' => 'boleta',   // tipo que se asigna al conciliar (se puede cambiar a factura en la pantalla)

    // Inicio de la carga histórica (comando haulmer:historico y botón de la pantalla)
    'historico_desde' => env('HAULMER_HISTORICO_DESDE', '2026-10-01'),

    'por_pagina' => 25,
];
