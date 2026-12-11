<?php

namespace App\Services\Gastos;

use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Cliente HTTP de la API de integración de App Gastos. */
class GastosClient
{
    public static function configurado(): bool
    {
        return config('gastos.activo') && config('gastos.url') !== '' && !empty(config('gastos.token'));
    }

    private static function http()
    {
        return Http::withToken((string) config('gastos.token'))->acceptJson()->timeout((int) config('gastos.timeout', 15))->baseUrl(config('gastos.url') . '/api/integracion');
    }

    /**
     * Catálogos de App Gastos (se guardan 10 minutos).
     *
     * @return array{tipo_gastos:array,categoria_gastos:array,medio_pagos:array,proveedores:array,estados:array}
     */
    public static function catalogos(bool $forzar = false): array
    {
        if (!self::configurado()) {
            throw new DomainException('La conexión con App Gastos no está configurada (GASTOS_API_URL / GASTOS_API_TOKEN).');
        }
        if ($forzar) {
            Cache::forget('gastos.catalogos');
        }

        return Cache::remember('gastos.catalogos', 600, function () {
            try {
                $r = self::http()->get('/catalogos');
            } catch (Throwable $e) {
                throw new DomainException('No se pudo conectar con App Gastos: ' . $e->getMessage());
            }
            if ($r->failed()) {
                throw new DomainException('App Gastos respondió ' . $r->status() . ': ' . ($r->json('mensaje') ?: 'error al leer los catálogos.'));
            }

            return (array) $r->json();
        });
    }

    /**
     * Crea el gasto. Es idempotente por "referencia": reenviarlo no duplica.
     *
     * @return array{id:int,creado:bool}
     */
    public static function crearGasto(array $payload): array
    {
        if (!self::configurado()) {
            throw new DomainException('La conexión con App Gastos no está configurada (GASTOS_API_URL / GASTOS_API_TOKEN).');
        }
        try {
            $r = self::http()->post('/gastos', $payload);
        } catch (Throwable $e) {
            throw new DomainException('No se pudo conectar con App Gastos: ' . $e->getMessage());
        }
        if ($r->status() === 422) {
            $err = collect((array) $r->json('errors'))->flatten()->implode(' ');
            throw new DomainException('App Gastos rechazó el gasto: ' . ($err ?: (string) $r->json('message')));
        }
        if ($r->failed()) {
            throw new DomainException('App Gastos respondió ' . $r->status() . ': ' . mb_substr((string) ($r->json('mensaje') ?: $r->body()), 0, 200));
        }

        return ['id' => (int) $r->json('id'), 'creado' => (bool) $r->json('creado')];
    }
}
