<?php

namespace App\Services\Facturas;

use App\Models\FacturaCarga;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/** Lee una factura (imagen o PDF) con Claude y devuelve los datos estructurados SIN interpretarlos. */
class TranscriptorService
{
    /** @return array{raw:array,modelo:string,tokens_entrada:int,tokens_salida:int,duracion_ms:int} */
    public function transcribir(FacturaCarga $carga): array
    {
        $clave = config('facturas.api_key');
        if (!$clave) {
            throw new TranscripcionException('Falta ANTHROPIC_API_KEY en el archivo .env.', false);
        }

        $disco = Storage::disk(config('facturas.disco'));
        if (!$disco->exists($carga->archivo_path)) {
            throw new TranscripcionException('El archivo de la factura ya no existe en el servidor.', false);
        }

        $contenido = (string) $disco->get($carga->archivo_path);
        $mime = ImagenService::mimeReal($contenido) ?? $carga->archivo_mime;
        $archivo = ImagenService::preparar($contenido, $mime, (int) config('facturas.max_lado', 2200));

        $bloqueArchivo = $archivo['tipo'] === 'document'
            ? ['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => $archivo['media_type'], 'data' => $archivo['data']]]
            : ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $archivo['media_type'], 'data' => $archivo['data']]];

        $modelo = (string) config('facturas.modelo');
        $cuerpo = [
            'model'       => $modelo,
            'max_tokens'  => (int) config('facturas.max_tokens', 8192),
            'system'      => self::instrucciones(),
            'tools'       => [self::esquema()],
            // Los modelos nuevos no aceptan forzar la herramienta (type: tool/any): se pide en el mensaje y se deja en auto
            'tool_choice' => ['type' => 'auto'],
            'messages'    => [[
                'role'    => 'user',
                'content' => [$bloqueArchivo, ['type' => 'text', 'text' => 'Transcribe esta factura de proveedor. Responde SOLO llamando a la herramienta registrar_factura, sin texto adicional.']],
            ]],
        ];

        $t0 = microtime(true);
        try {
            $resp = Http::withHeaders(['x-api-key' => $clave, 'anthropic-version' => '2023-06-01'])
                ->timeout((int) config('facturas.timeout', 120))
                ->acceptJson()->asJson()
                ->post((string) config('facturas.api_url'), $cuerpo);
        } catch (ConnectionException $e) {
            throw new TranscripcionException('No hubo conexión con la IA: ' . $e->getMessage(), true);
        }
        $ms = (int) round((microtime(true) - $t0) * 1000);

        if (!$resp->successful()) {
            $detalle = (string) ($resp->json('error.message') ?? $resp->body());
            $detalle = mb_substr($detalle, 0, 300);
            $codigo = $resp->status();
            $reintentable = in_array($codigo, [408, 409, 429, 500, 502, 503, 504, 529], true);
            $mensaje = match (true) {
                in_array($codigo, [401, 403], true) => 'La clave de la IA no es válida o no tiene permiso (' . $codigo . ').',
                $codigo === 413 => 'El archivo es demasiado grande para la IA.',
                $codigo === 429 => 'La IA está limitando las solicitudes (429). Se reintentará.',
                $codigo === 529 => 'La IA está saturada (529). Se reintentará.',
                default => "Error de la IA ({$codigo}): {$detalle}",
            };
            throw new TranscripcionException($mensaje, $reintentable, $codigo);
        }

        $datos = $resp->json();
        $raw = null;
        foreach ((array) ($datos['content'] ?? []) as $bloque) {
            if (($bloque['type'] ?? '') === 'tool_use' && ($bloque['name'] ?? '') === 'registrar_factura') {
                $raw = (array) ($bloque['input'] ?? []);
                break;
            }
        }

        if ($raw === null) {
            // Respaldo: a veces responde con un JSON en texto en lugar de llamar a la herramienta
            foreach ((array) ($datos['content'] ?? []) as $bloque) {
                if (($bloque['type'] ?? '') === 'text' && preg_match('/\{.*\}/s', (string) $bloque['text'], $m)) {
                    $j = json_decode($m[0], true);
                    if (is_array($j) && isset($j['lineas'])) {
                        $raw = $j;
                        break;
                    }
                }
            }
        }

        if ($raw === null || $raw === []) {
            throw new TranscripcionException('La IA no devolvió datos estructurados.', true);
        }
        if (($datos['stop_reason'] ?? '') === 'max_tokens') {
            throw new TranscripcionException('La respuesta de la IA se cortó (factura demasiado larga). Sube la factura por partes o aumenta max_tokens.', false);
        }

        return [
            'raw'            => $raw,
            'modelo'         => (string) ($datos['model'] ?? $modelo),
            'tokens_entrada' => (int) ($datos['usage']['input_tokens'] ?? 0),
            'tokens_salida'  => (int) ($datos['usage']['output_tokens'] ?? 0),
            'duracion_ms'    => $ms,
        ];
    }

    public static function instrucciones(): string
    {
        $empresa = config('facturas.rut_empresa');

        return <<<TXT
Eres un transcriptor de documentos de compra chilenos: facturas electrónicas, facturas exentas, boletas electrónicas, vouchers o comprobantes de pago (tarjeta, transferencia, caja), guías de despacho y notas de crédito.
La imagen puede ser una foto de celular: puede estar girada, arrugada, con poca luz o ser un ticket largo. Léela completa.

REGLAS
1. Transcribe SOLO lo que está impreso. No inventes, no corrijas aritmética, no calcules totales. Si un dato no se ve, déjalo en null.
2. Números: devuélvelos como números JSON con punto decimal, sin símbolo de peso ni separador de miles. En Chile el punto separa miles y la coma los decimales: "1,15" → 1.15 ; "24.300" → 24300 ; "5.789,916" → 5789.916.
3. proveedor = quien EMITE el documento (RUT y nombre en el encabezado/timbre). receptor = el cliente ("Señores", "Datos Cliente"), normalmente Amasandería Caprixo (RUT {$empresa}). No los confundas.
4. Cada producto es una línea. Usa importe_linea = el importe de esa línea tal como está impreso (columna neto / valor / total de la línea). Marca importe_incluye_iva = true SOLO si esa columna incluye IVA (bruto). Si hay precio unitario, ponlo en precio_unitario y marca precio_incluye_iva según corresponda (en supermercados el precio unitario suele traer IVA aunque la columna de importe sea neta).
5. descuento_linea: descuento de esa línea como número positivo, en la misma base (neto o bruto) que importe_linea. Si no hay, null.
6. totales: neto, exento, iva (IVA 19%), otros_impuestos (suma de ILA, IVA anticipado, impuesto específico y similares; detalla cada uno en otros_impuestos_detalle), descuento_total (si el documento lo informa) y total (monto total a pagar).
7. medio_pago: como figure en el documento (efectivo, debito, credito = tarjeta de crédito, transferencia, cheque, credito_proveedor = a crédito con el proveedor, desconocido).
8. confianza: 0-100 según qué tan seguro estás de la lectura. Si la imagen no se lee bien, legible=false y explica en observaciones qué datos son dudosos.
9. Detecta el TIPO de documento y ponlo en tipo_documento: factura, factura exenta, boleta, voucher (comprobante de pago de tarjeta/transferencia/caja sin valor tributario), guía de despacho o nota de crédito.
10. Boletas: los precios y el total ya incluyen IVA (importe_incluye_iva = true). Casi nunca traen el neto: déjalo en null; el IVA solo si está impreso ("El IVA de esta boleta es $...").
11. Vouchers y comprobantes de pago: normalmente NO traen productos. En ese caso devuelve lineas = [] (arreglo vacío), no inventes productos. proveedor = el comercio (nombre y RUT si aparecen), numero_documento = N° de operación, boleta o comprobante, medio_pago = el que indique (tarjeta crédito/débito, transferencia) y totales.total = monto pagado.
12. Si el documento tiene varias páginas o hay varias facturas en la imagen, transcribe solo la primera completa y avisa en observaciones.
TXT;
    }

    /** Definición de la herramienta: obliga a la IA a responder con esta estructura. */
    public static function esquema(): array
    {
        $num = ['type' => ['number', 'null']];
        $txt = ['type' => ['string', 'null']];

        return [
            'name'        => 'registrar_factura',
            'description' => 'Registra los datos leídos de una factura, boleta o comprobante de compra. lineas puede ir vacío si el documento no trae detalle.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'legible'          => ['type' => 'boolean'],
                    'confianza'        => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100],
                    'tipo_documento'   => ['type' => 'string', 'description' => 'factura, factura exenta, boleta, voucher (comprobante de pago), guía de despacho o nota de crédito'],
                    'numero_documento' => ['type' => ['string', 'null'], 'description' => 'Folio / N° del documento'],
                    'fecha_emision'    => ['type' => ['string', 'null'], 'description' => 'AAAA-MM-DD'],
                    'proveedor' => ['type' => 'object', 'properties' => ['rut' => $txt, 'nombre' => $txt, 'giro' => $txt]],
                    'receptor'  => ['type' => 'object', 'properties' => ['rut' => $txt, 'nombre' => $txt]],
                    'medio_pago' => $txt,
                    'lineas' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'codigo'              => $txt,
                                'descripcion'         => ['type' => 'string'],
                                'cantidad'            => $num,
                                'unidad'              => $txt,
                                'precio_unitario'     => $num,
                                'precio_incluye_iva'  => ['type' => 'boolean'],
                                'importe_linea'       => $num,
                                'importe_incluye_iva' => ['type' => 'boolean'],
                                'descuento_linea'     => $num,
                                'exenta'              => ['type' => 'boolean'],
                            ],
                            'required' => ['descripcion', 'cantidad', 'importe_linea', 'importe_incluye_iva'],
                        ],
                    ],
                    'totales' => [
                        'type' => 'object',
                        'properties' => [
                            'neto' => $num, 'exento' => $num, 'iva' => $num, 'otros_impuestos' => $num, 'descuento_total' => $num, 'total' => $num,
                            'otros_impuestos_detalle' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['nombre' => ['type' => 'string'], 'monto' => $num]]],
                        ],
                    ],
                    'observaciones' => $txt,
                ],
                'required' => ['legible', 'confianza', 'tipo_documento', 'proveedor', 'lineas', 'totales'],
            ],
        ];
    }
}
