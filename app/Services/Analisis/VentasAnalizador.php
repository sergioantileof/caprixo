<?php

namespace App\Services\Analisis;

use App\Models\AnalisisVenta;
use App\Services\Facturas\TranscripcionException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Envía a Claude el resumen de ventas y guarda la conclusión (Markdown) en el análisis. */
class VentasAnalizador
{
    public static function instrucciones(): string
    {
        return <<<'TXT'
Eres un analista de operaciones y ventas de Caprixo, un negocio chileno de alimentos (pizzas, empanadas, pastelería y panes, más algunos productos de otros fabricantes). Recibirás en JSON un resumen de ventas de un período, con filtros elegidos por el dueño, y debes entregar una conclusión práctica para decidir qué producir y qué reponer.

REGLAS
- Usa SOLO los datos entregados. No inventes cifras, productos ni proveedores. Si falta un dato (por ejemplo stock sin inicializar, "stock": null), dilo y no lo estimes.
- Los campos "calculo_preliminar" ya traen cifras calculadas por el sistema: úsalas como base y ajústalas con criterio (redondea a múltiplos prácticos, justifica los cambios). No rehagas la aritmética desde cero ni contradigas los totales.
- Los días de la semana vienen en español; "promedio_por_dia" es el promedio de unidades vendidas en ese día de la semana, considerando cuántas veces ocurrió en el período (campo "repeticiones_por_dia_semana"). Si un día se repitió pocas veces (menos de 4), advierte que la conclusión es frágil.
- "clase_abc": A = productos que concentran ~80% de las unidades, B = siguiente 15%, C = el resto.
- "origen": "Fabricación propia" = se produce en Caprixo (tiene receta). "Reventa (otros fabricantes)" = se compra hecho a un proveedor. "Sin clasificar" = no se pudo determinar; menciónalo para que el usuario lo corrija.
- Cantidades en las unidades que traen los datos. Montos en pesos chilenos (CLP), sin decimales y con punto como separador de miles.
- Sé concreto y breve. Tablas en Markdown cuando ayuden. Nada de relleno ni de explicaciones sobre cómo funcionas.

ENTREGA (Markdown, en este orden y con estos títulos exactos)
## 1. Resumen ejecutivo
3 a 6 viñetas con lo más importante del período (volumen, ingresos, productos y días clave, alertas).

## 2. Productos más vendidos y días de la semana
Agrupa los productos más vendidos en grupos con sentido (por ejemplo: "Estrellas de todos los días", "Fuertes en fin de semana", "Fuertes a inicios de semana", "Estables", "Baja rotación"). Para cada grupo indica qué productos incluye, en qué días de la semana se venden más (con el promedio por día) y qué implica. Cierra con una tabla: Producto | Origen | Unidades | % del total | Días más fuertes.

## 3. Plan de producción diaria (productos de fabricación propia)
Solo productos con origen "Fabricación propia". Propón una tabla con los días de lunes a domingo en columnas y los productos en filas, con las unidades a producir cada día para no quedarse sin stock. Método: demanda promedio de ese día + el margen de seguridad indicado en "parametros", y en el primer día ajusta por el stock actual y el stock mínimo. Si hay receta, agrega al final un recuadro con las materias primas críticas de la semana (según rendimiento e ingredientes) y avisa si el stock de alguna no alcanza. Indica los supuestos (por ejemplo, que se produce el mismo día de la venta).

## 4. Reposición de productos de otros fabricantes
Solo productos con origen "Reventa (otros fabricantes)". Compara el stock actual con la demanda y el stock mínimo. Tabla: Producto | Proveedor | Stock actual | Stock mínimo | Venta diaria prom. | Cobertura (días) | Reponer | Prioridad (alta/media/baja). Ordena por prioridad. Agrupa por proveedor al final con lo que habría que pedirle a cada uno.

## 5. Alertas y supuestos
Datos faltantes o dudosos (stock sin conteo, productos sin clasificar, pocos días de historia, productos sin ventas), y 2 o 3 sugerencias para mejorar el análisis la próxima vez.

Si una sección no aplica (por ejemplo no hay productos de reventa en los datos), escribe una línea indicándolo.
TXT;
    }

    /** @throws TranscripcionException */
    public static function analizar(AnalisisVenta $a): void
    {
        $clave = (string) config('facturas.api_key');
        if ($clave === '') {
            throw new TranscripcionException('Falta configurar ANTHROPIC_API_KEY en el servidor.', false);
        }

        $datos = (string) $a->datos;
        $modelo = trim((string) config('analisis.modelo')) ?: 'claude-sonnet-5-5';
        $cuerpo = [
            'model'      => $modelo,
            'max_tokens' => (int) config('analisis.max_tokens', 8000),
            'system'     => self::instrucciones(),
            'messages'   => [[
                'role'    => 'user',
                'content' => "Estos son los datos de ventas (JSON). Genera la conclusión según las instrucciones.\n\n" . $datos,
            ]],
        ];

        $t0 = microtime(true);
        try {
            $resp = Http::withHeaders(['x-api-key' => $clave, 'anthropic-version' => '2023-06-01'])
                ->timeout((int) config('analisis.timeout', 240))
                ->acceptJson()->asJson()
                ->post((string) config('facturas.api_url'), $cuerpo);
        } catch (ConnectionException $e) {
            throw new TranscripcionException('No hubo conexión con la IA: ' . $e->getMessage(), true);
        }
        $ms = (int) round((microtime(true) - $t0) * 1000);

        if (!$resp->successful()) {
            $detalle = mb_substr((string) ($resp->json('error.message') ?? $resp->body()), 0, 300);
            $codigo = $resp->status();
            $mensaje = match (true) {
                in_array($codigo, [401, 403], true) => 'La clave de la IA no es válida o no tiene permiso (' . $codigo . ').',
                $codigo === 429 => 'La IA está limitando las solicitudes (429). Se reintentará.',
                $codigo === 529 => 'La IA está saturada (529). Se reintentará.',
                default => "Error de la IA ({$codigo}): {$detalle} [modelo enviado: «{$modelo}»]",
            };
            throw new TranscripcionException($mensaje, in_array($codigo, [408, 409, 429, 500, 502, 503, 504, 529], true), $codigo);
        }

        $texto = '';
        foreach ((array) $resp->json('content', []) as $bloque) {
            if (($bloque['type'] ?? '') === 'text') {
                $texto .= $bloque['text'];
            }
        }
        $texto = trim($texto);
        if ($texto === '') {
            throw new TranscripcionException('La IA no devolvió texto.', true);
        }

        $a->update([
            'estado'         => 'listo',
            'conclusion'     => $texto,
            'modelo'         => (string) ($resp->json('model') ?: $modelo),
            'tokens_entrada' => (int) $resp->json('usage.input_tokens'),
            'tokens_salida'  => (int) $resp->json('usage.output_tokens'),
            'duracion_ms'    => $ms,
            'error'          => null,
        ]);
    }
}
