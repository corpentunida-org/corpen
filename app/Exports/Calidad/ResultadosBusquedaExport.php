<?php

namespace App\Exports\Calidad;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Resultados de la búsqueda documental: SOLO metadatos (nunca el contenido del PDF ni rutas).
 * Recibe los documentos ya filtrados por visibilidad (BuscadorDocumentos::exportar).
 */
class ResultadosBusquedaExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public function __construct(private Collection $documentos)
    {
    }

    public function collection(): Collection
    {
        return $this->documentos->map(fn ($d) => [
            $d->radicado,
            $d->titulo,
            $d->tipoDocumental?->nombre,
            $d->area ? "{$d->area->codigo} · {$d->area->nombre}" : null,
            $d->serie?->nombre,
            $d->asunto,
            $d->fecha_documento?->format('Y-m-d'),
            $d->emisor,
            $d->destinatario,
            $d->tercero,
            $d->referencia_externa,
            $d->etiquetas->pluck('nombre')->implode(', '),
            $d->estado?->nombre,
            $d->hereda_permisos ? 'Hereda de la carpeta' : 'Propios',
            $d->fecha_vencimiento?->format('Y-m-d'),
            $d->carpeta?->nombre,
            $d->version_actual,
            $d->autor?->name,
            $d->created_at?->format('Y-m-d H:i'),
        ]);
    }

    public function headings(): array
    {
        return [
            'Radicado', 'Título', 'Tipo documental', 'Área', 'Serie', 'Asunto', 'Fecha del documento', 'Emisor',
            'Destinatario', 'Tercero', 'Referencia externa', 'Palabras clave', 'Estado', 'Permisos',
            'Vencimiento', 'Carpeta', 'Versión', 'Registrado por', 'Fecha de carga',
        ];
    }
}
