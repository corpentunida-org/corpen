<?php

namespace App\Services\Calidad\Busqueda;

/**
 * Criterios de la búsqueda rápida (texto) y avanzada (filtros que corresponden al formulario de
 * registro). Inmutable; se construye desde los datos validados de BuscarDocumentosRequest.
 */
final class CriteriosBusqueda
{
    public const ORDENES = ['relevancia' => 'Relevancia', 'fecha' => 'Fecha del documento', 'titulo' => 'Título'];

    /** Filtros avanzados (nombre del campo => tipo). */
    public const FILTROS = [
        'area_id' => 'int', 'tipo_documental_id' => 'int', 'serie_id' => 'int', 'estado_id' => 'int',
        'fecha_desde' => 'string', 'fecha_hasta' => 'string',
        'carga_desde' => 'string', 'carga_hasta' => 'string', 'emisor' => 'string', 'destinatario' => 'string',
        'tercero' => 'string', 'etiquetas' => 'array', 'subido_por' => 'int', 'carpeta_id' => 'int',
        'subcarpetas' => 'bool', 'por_vencer' => 'bool',
    ];

    private function __construct(public readonly string $texto, public readonly array $filtros, public readonly string $orden)
    {
    }

    public static function desde(array $datos): self
    {
        $filtros = [];
        foreach (self::FILTROS as $campo => $tipo) {
            $v = $datos[$campo] ?? null;
            if ($v === null || $v === '' || $v === []) {
                continue;
            }
            $filtros[$campo] = match ($tipo) {
                'int'   => (int) $v,
                'bool'  => (bool) $v,
                'array' => array_values(array_filter(array_map(fn ($x) => trim((string) $x), (array) $v))),
                default => trim((string) $v),
            };
        }
        // "Incluir subcarpetas" sin carpeta no filtra nada; "por vencer" desmarcado tampoco.
        if (empty($filtros['carpeta_id'])) {
            unset($filtros['subcarpetas']);
        }
        $filtros = array_filter($filtros, fn ($v) => $v !== false && $v !== []);

        $orden = $datos['orden'] ?? 'relevancia';

        return new self(trim((string) ($datos['q'] ?? '')), $filtros, array_key_exists($orden, self::ORDENES) ? $orden : 'relevancia');
    }

    public function filtro(string $campo, mixed $defecto = null): mixed
    {
        return $this->filtros[$campo] ?? $defecto;
    }

    public function tieneFiltros(): bool
    {
        return $this->filtros !== [];
    }

    /** ¿Hay algo que buscar? Sin texto ni filtros no se lista nada (evita volcar todo el archivo). */
    public function tieneAlgo(): bool
    {
        return $this->texto !== '' || $this->tieneFiltros();
    }

    /** Para la auditoría. */
    public function paraAuditoria(): array
    {
        return array_filter(['q' => $this->texto, 'filtros' => $this->filtros, 'orden' => $this->orden]);
    }
}
