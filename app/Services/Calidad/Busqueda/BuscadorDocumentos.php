<?php

namespace App\Services\Calidad\Busqueda;

use App\Models\Calidad\Documento;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Contrato del motor de búsqueda del módulo Calidad. La implementación actual es MySQL FULLTEXT
 * (BuscadorMysql); se puede cambiar por Meilisearch o por búsqueda semántica con embeddings
 * enlazando otra clase en AppServiceProvider, sin tocar controladores ni vistas.
 *
 * REGLA para cualquier implementación: todo resultado, conteo y sugerencia pasa por
 * Documento::visiblesPara($user). Un documento no visible nunca debe aparecer, ni contarse.
 */
interface BuscadorDocumentos
{
    /**
     * Resultados paginados. Cada elemento es un Documento con estos atributos extra:
     *   - puntaje (float|null)        relevancia calculada
     *   - titulo_resaltado (string)   HTML seguro con <mark>
     *   - fragmento_html (?string)    HTML seguro con <mark>, recorte donde aparece el término
     *   - fragmento_pagina (?int)     página del fragmento (para abrir el PDF en #page=N)
     */
    public function buscar(CriteriosBusqueda $criterios, User $user, int $porPagina = 15, int $pagina = 1): LengthAwarePaginator;

    /** Documento visible cuyo radicado coincide exactamente con el texto, para ir directo a él. */
    public function porRadicado(string $texto, User $user): ?Documento;

    /**
     * Sugerencias para el autocompletado: [['tipo' => radicado|titulo|etiqueta, 'texto' => ..., 'documento_id' => ?int], ...]
     */
    public function sugerencias(string $texto, User $user, int $limite = 8): array;

    /** Todos los resultados (hasta $maximo) con sus relaciones, para exportar a Excel. */
    public function exportar(CriteriosBusqueda $criterios, User $user, int $maximo = 5000): Collection;
}
