<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use App\Services\Comunicaciones\ComunicacionService;
use App\Services\Comunicaciones\Estados;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ComunicacionesExport implements Export, WithMultipleSheets
{
    public function __construct(private ComunicacionService $svc, private ?string $desde, private ?string $hasta, private ?string $canal)
    {
    }

    public function sheets(): array
    {
        $m = $this->svc->metricas($this->desde, $this->hasta, $this->canal);

        $resumen = [];
        foreach ($m['resumen'] as $canal => $r) {
            $env = max((int) $r['enviados'], 1);
            $resumen[] = [
                $canal === 'email' ? 'Email' : 'WhatsApp', (int) $r['total'], (int) $r['enviados'], (int) $r['entregados'], (int) $r['leidos'],
                (int) $r['fallidos'], (int) $r['cancelados'],
                round($r['entregados'] / $env * 100, 1), round($r['leidos'] / $env * 100, 1),
            ];
        }

        $detalle = DB::table('comunicacion_envios as e')
            ->leftJoin('users as u', 'u.id', '=', 'e.user_id')
            ->leftJoin('comunicacion_plantillas as p', 'p.id', '=', 'e.plantilla_id')
            ->when($this->desde, fn ($q) => $q->where('e.created_at', '>=', $this->desde . ' 00:00:00'))
            ->when($this->hasta, fn ($q) => $q->where('e.created_at', '<=', $this->hasta . ' 23:59:59'))
            ->when($this->canal, fn ($q) => $q->where('e.canal', $this->canal))
            ->orderByDesc('e.id')->limit(50000)
            ->get(['e.created_at', 'e.canal', 'e.tipo', 'u.codigo', 'u.name', 'u.lastname', 'e.destino', 'p.nombre as plantilla', 'e.asunto', 'e.estado', 'e.enviado_at', 'e.entregado_at', 'e.leido_at', 'e.clics', 'e.error'])
            ->map(fn ($r) => [
                $r->created_at, $r->canal === 'email' ? 'Email' : 'WhatsApp', $r->tipo, $r->codigo, trim($r->name . ' ' . $r->lastname),
                $r->destino, $r->plantilla, $r->asunto, Estados::ETIQUETAS[$r->estado] ?? $r->estado,
                $r->enviado_at, $r->entregado_at, $r->leido_at, (int) $r->clics, $r->error,
            ])->all();

        return [
            new HojaComunicaciones('Resumen', ['Canal', 'Registrados', 'Enviados', 'Entregados', 'Leídos', 'Fallidos', 'Cancelados', '% Entregados', '% Leídos'], $resumen),
            new HojaComunicaciones('Envíos', ['Fecha', 'Canal', 'Tipo', 'Código', 'Cliente', 'Destino', 'Plantilla', 'Asunto', 'Estado', 'Enviado', 'Entregado', 'Leído', 'Clics', 'Error'], $detalle),
        ];
    }
}
