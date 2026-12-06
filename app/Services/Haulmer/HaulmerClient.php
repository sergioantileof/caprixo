<?php

namespace App\Services\Haulmer;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Conexión con la API de reportes de Haulmer (POST /Report/get-report). */
class HaulmerClient
{
    /**
     * Una página de transacciones de una máquina.
     *
     * @return array{reports:array,totalPages:int,totalItems:int}
     */
    public static function pagina(string $serie, string $desde, string $hasta, int $pagina = 1): array
    {
        $clave = (string) config('services.haulmer.x_api_key');
        if ($clave === '') {
            throw new RuntimeException('Falta configurar services.haulmer.x_api_key (la clave de la API de Haulmer).');
        }

        $cuerpo = [
            'Filters'  => ['StartDate' => $desde, 'EndDate' => $hasta, 'SerialNumber' => $serie],
            'page'     => $pagina,
            'pageSize' => (int) config('haulmer.page_size', 20),
        ];

        $resp = null;
        for ($intento = 1; $intento <= 3; $intento++) {
            try {
                $resp = Http::withHeaders(['X-API-Key' => $clave])->acceptJson()->asJson()
                    ->timeout((int) config('haulmer.timeout', 30))
                    ->post(config('haulmer.url') . '/Report/get-report', $cuerpo);
            } catch (ConnectionException $e) {
                if ($intento === 3) {
                    throw new RuntimeException('Sin conexión con Haulmer: ' . $e->getMessage());
                }
                sleep($intento * 2);
                continue;
            }
            if ($resp->serverError() && $intento < 3) {
                sleep($intento * 2);
                continue;
            }
            break;
        }

        if ($resp->status() === 404) {
            return ['reports' => [], 'totalPages' => 0, 'totalItems' => 0]; // «No transactions found»: no es un error
        }
        if (!$resp->successful()) {
            throw new RuntimeException('Haulmer respondió ' . $resp->status() . ': ' . mb_substr((string) ($resp->json('message') ?? $resp->body()), 0, 200));
        }

        $c = (array) $resp->json('content', []);

        return [
            'reports'    => (array) ($c['reports'] ?? []),
            'totalPages' => (int) ($c['totalPages'] ?? 1),
            'totalItems' => (int) ($c['totalItems'] ?? 0),
        ];
    }
}
