<?php

namespace App\Console\Commands;

use App\Models\FacturaCarga;
use App\Services\Facturas\FacturaAprobacionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Aprobación en lote SOLO de las facturas "limpias": sin advertencias, confianza alta, proveedor ya existente,
 * todas las líneas asignadas y sin bloqueos. El resto queda para revisión manual.
 *
 *  php artisan facturas:aprobar-seguras                 (simula)
 *  php artisan facturas:aprobar-seguras --aplicar
 */
class FacturasAprobarSeguras extends Command
{
    protected $signature = 'facturas:aprobar-seguras {--aplicar} {--confianza=90} {--sin-stock : Registra las compras sin mover el stock} {--usuario=}';
    protected $description = 'Aprueba en lote las facturas sin advertencias y con todo emparejado';

    public function handle(FacturaAprobacionService $svc): int
    {
        $uid = (int) ($this->option('usuario') ?: DB::table('users')->where('admin', true)->orderBy('id')->value('id'));
        $minimo = (int) $this->option('confianza');
        $ok = [];
        $dudosas = 0;

        $cargas = FacturaCarga::with('items')->where('estado', FacturaCarga::POR_REVISAR)->orderBy('fecha_documento')->orderBy('id')->get();
        foreach ($cargas as $c) {
            $limpia = empty($c->advertencias)
                && ($c->confianza ?? 0) >= $minimo
                && $c->proveedor_id
                && $c->items->isNotEmpty()
                && $c->items->every(fn ($i) => in_array($i->destino, ['subproducto', 'materia_prima'], true) && $i->item_id && (int) $i->sugerido_score >= 90)
                && !$svc->bloqueos($c);
            $limpia ? $ok[] = $c : $dudosas++;
        }

        $this->info(count($ok) . ' factura(s) seguras · ' . $dudosas . ' requieren revisión manual.');
        foreach ($ok as $c) {
            $this->line("  #{$c->id} {$c->proveedor_nombre} N° {$c->numero_documento} " . ($c->fecha_documento?->format('d-m-Y')) . ' $' . number_format($c->total, 0, ',', '.'));
        }

        if (!$this->option('aplicar')) {
            $this->warn('SIMULACIÓN. Agrega --aplicar para registrarlas.');
            return self::SUCCESS;
        }

        $hechas = 0;
        foreach ($ok as $c) {
            try {
                $svc->aprobar($c, $uid, ['con_stock' => !$this->option('sin-stock'), 'actualizar_costos' => false]);
                $hechas++;
            } catch (\Throwable $e) {
                $this->error("#{$c->id}: " . $e->getMessage());
            }
        }
        $this->info("{$hechas} compra(s) registradas.");

        return self::SUCCESS;
    }
}
