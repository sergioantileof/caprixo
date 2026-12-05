<?php

return [
    // Si la variable existe pero está vacía en .env, se usa el modelo por defecto
    'modelo'      => env('ANALISIS_MODELO') ?: (env('FACTURAS_MODELO') ?: 'claude-sonnet-5-5'),
    'max_tokens'  => 8000,
    'timeout'     => 240,   // segundos
    'top'         => 40,    // máximo de productos enviados a Claude (los más vendidos)
    'dias_cobertura' => 7,  // días de venta que se quiere cubrir al reponer
    'margen_produccion' => 10, // % extra sobre la demanda promedio al planificar producción
];
