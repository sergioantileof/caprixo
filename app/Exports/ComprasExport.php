<?php

namespace App\Exports;

use App\Services\ComprasBuscador;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

/** Excel de la búsqueda de compras: hoja "Compras" (una fila por factura) y hoja "Detalle" (una fila por producto). */
class ComprasExport implements Export, WithMultipleSheets
{
    public function __construct(private array $filtros)
    {
    }

    public function sheets(): array
    {
        return [new ComprasHojaResumen($this->filtros), new ComprasHojaDetalle($this->filtros)];
    }
}

class ComprasHojaResumen implements FromCollection, WithHeadings, WithMapping, WithTitle, ShouldAutoSize
{
    public function __construct(private array $f)
    {
    }

    public function collection()
    {
        return ComprasBuscador::consulta($this->f)->with(['proveedor', 'estado', 'user'])->orderByDesc('created_at')->orderByDesc('id')->get();
    }

    public function headings(): array
    {
        return ['N° orden', 'Fecha', 'Proveedor', 'RUT', 'Tipo documento', 'N° documento', 'Medio de pago', 'Estado', 'Neto', 'IVA', 'Total', 'Origen', 'Usuario'];
    }

    public function map($c): array
    {
        return [
            'CX-' . str_pad((string) $c->id, 6, '0', STR_PAD_LEFT),
            $c->created_at?->format('d-m-Y'),
            $c->proveedor ? ucwords($c->proveedor->titulo) : '',
            $c->proveedor ? $c->proveedor->rut . '-' . strtoupper($c->proveedor->dv) : '',
            ucwords(str_replace('_', ' ', (string) $c->tipo_documento)),
            $c->numero_documento,
            ucwords((string) $c->medio_pago),
            $c->estado ? ucwords($c->estado->titulo) : '',
            (int) $c->neto, (int) $c->iva, (int) $c->total,
            $c->factura_carga_id ? 'Factura cargada' : 'Manual',
            $c->user->usuario ?? '',
        ];
    }

    public function title(): string
    {
        return 'Compras';
    }
}

class ComprasHojaDetalle implements FromCollection, WithHeadings, WithMapping, WithTitle, ShouldAutoSize
{
    public function __construct(private array $f)
    {
    }

    /** Una fila por línea; si se buscó por producto, solo las líneas que coinciden. */
    public function collection()
    {
        $compras = ComprasBuscador::consulta($this->f)
            ->with(['proveedor', 'estado', 'productos' => ComprasBuscador::lineasDe($this->f)])
            ->orderByDesc('created_at')->orderByDesc('id')->get();

        $filas = collect();
        foreach ($compras as $c) {
            foreach ($c->productos as $l) {
                $filas->push([$c, $l]);
            }
        }

        return $filas;
    }

    public function headings(): array
    {
        return ['N° orden', 'Fecha', 'Proveedor', 'Tipo documento', 'N° documento', 'Estado', 'Ítem', 'Categoría', 'Cantidad', 'Precio unitario neto', 'Neto línea', 'Total línea'];
    }

    public function map($par): array
    {
        [$c, $l] = $par;

        return [
            'CX-' . str_pad((string) $c->id, 6, '0', STR_PAD_LEFT),
            $c->created_at?->format('d-m-Y'),
            $c->proveedor ? ucwords($c->proveedor->titulo) : '',
            ucwords(str_replace('_', ' ', (string) $c->tipo_documento)),
            $c->numero_documento,
            $c->estado ? ucwords($c->estado->titulo) : '',
            $l->nombreItem(),
            $l->materia_prima_id
                ? (\App\Models\MateriaPrima::CATEGORIAS[$l->materiaPrima?->categoria ?? ''] ?? 'Materia prima')
                : \App\Models\MateriaPrima::CATEGORIAS['subproducto'],
            (float) $l->cantidad,
            $l->precio_unitario_neto !== null ? (float) $l->precio_unitario_neto : ((float) $l->cantidad > 0 ? round($l->neto / $l->cantidad, 2) : null),
            (int) $l->neto,
            (int) $l->total,
        ];
    }

    public function title(): string
    {
        return 'Detalle';
    }
}
