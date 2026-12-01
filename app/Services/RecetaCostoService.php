<?php

namespace App\Services;

use App\Models\MateriaPrima;
use App\Models\Receta;
use Illuminate\Support\Facades\DB;

class RecetaCostoService
{
    /**
     * Costo neto por unidad de formato de la materia prima (por kilo, por bolsa, etc.).
     * Se calcula neto / cantidad (sin redondear) para no perder precisión.
     */
    public static function costoUnitario(MateriaPrima $materia): float
    {
        return $materia->cantidad > 0 ? $materia->neto / $materia->cantidad : 0.0;
    }

    /** Unidades de uso permitidas según el formato de compra de la materia prima. */
    public static function unidadesPermitidas(string $formato): array
    {
        return $formato === 'kilo'
            ? ['g' => 'gramos', 'kg' => 'kilos']
            : [$formato => $formato];
    }

    /** Factor para llevar la unidad de uso a la unidad de compra (g → kilo = 0,001). */
    public static function factor(string $formato, string $unidad): float
    {
        return ($formato === 'kilo' && $unidad === 'g') ? 0.001 : 1.0;
    }

    /** Costo neto de una línea de ingrediente. */
    public static function costoLinea(MateriaPrima $materia, float $cantidad, string $unidad): array
    {
        $costoUnitario = self::costoUnitario($materia);
        // Costo = cantidad ingresada × costo unitario neto. La unidad (g, kg...) es solo referencial: no se convierte.

        return [
            'costo_unitario' => $costoUnitario,
            'costo'          => round($costoUnitario * $cantidad, 2), // con centavos
        ];
    }

    /**
     * Costeo completo de la receta (todo en pesos enteros, netos salvo precio_venta).
     *
     *   costo_total  = ingredientes + costos fijos
     *   margen       = costo_total × margen%
     *   precio_neto  = (costo_total + margen) / (1 − comisión%)   ← la comisión de tarjetas se
     *                                                               cobra sobre el precio de venta
     *   iva          = precio_neto × 19%
     *   precio_venta = precio_neto + iva
     */
    public static function calcular(float $costoIngredientes, float $margen, float $comision, int $costosFijos, int $rendimiento): array
    {
        $costoIngredientes = (int) round($costoIngredientes); // el total de la receta sí se maneja en pesos enteros
        $iva = (float) config('recetas.iva', 0.19);
        $rendimiento = max(1, $rendimiento);
        $margen = max($margen, 0);
        $comision = min(max($comision, 0), 90); // evita dividir por cero

        $costoTotal = $costoIngredientes + $costosFijos;
        $margenMonto = (int) round($costoTotal * $margen / 100);
        $precioNeto = (int) round(($costoTotal + $margenMonto) / (1 - $comision / 100));
        $comisionMonto = (int) round($precioNeto * $comision / 100);
        $utilidad = $precioNeto - $comisionMonto - $costoTotal;
        $ivaMonto = (int) round($precioNeto * $iva);
        $precioVenta = $precioNeto + $ivaMonto;

        // Desglose por unidad: cada monto del total dividido por el rendimiento (con centavos, sin redondear a pesos)
        $porUnidad = array_map(fn ($v) => round($v / $rendimiento, 2), [
            'costo_ingredientes' => $costoIngredientes,
            'costos_fijos'       => $costosFijos,
            'costo_total'        => $costoTotal,
            'margen_monto'       => $margenMonto,
            'comision_monto'     => $comisionMonto,
            'precio_neto'        => $precioNeto,
            'iva'                => $ivaMonto,
            'precio_venta'       => $precioVenta,
            'utilidad'           => $utilidad,
        ]);

        return [
            'rendimiento'         => $rendimiento,
            'por_unidad'          => $porUnidad,
            'costo_ingredientes'  => $costoIngredientes,
            'costos_fijos'        => $costosFijos,
            'costo_total'         => $costoTotal,
            'margen_monto'        => $margenMonto,
            'comision_monto'      => $comisionMonto,
            'utilidad'            => $utilidad,
            'precio_neto'         => $precioNeto,
            'iva'                 => $ivaMonto,
            'precio_venta'        => $precioVenta,
            'costo_unidad'        => (int) round($costoTotal / $rendimiento),
            'precio_neto_unidad'  => (int) round($precioNeto / $rendimiento),
            'precio_venta_unidad' => (int) round($precioVenta / $rendimiento),
        ];
    }

    /** Vuelve a costear una receta guardada con los precios actuales de las materias primas. */
    public static function recalcular(Receta $receta): void
    {
        DB::transaction(function () use ($receta) {
            $receta->loadMissing('ingredientes.materiaPrima');

            $suma = 0;
            foreach ($receta->ingredientes as $linea) {
                $res = self::costoLinea($linea->materiaPrima, (float) $linea->cantidad, $linea->unidad);
                $linea->update(['costo_unitario' => $res['costo_unitario'], 'costo' => $res['costo']]);
                $suma += $res['costo'];
            }

            $receta->update(self::calcular(
                $suma,
                (float) $receta->margen_porcentaje,
                (float) $receta->comision_porcentaje,
                (int) $receta->costos_fijos,
                (int) $receta->rendimiento,
            ));
        });
    }
}
