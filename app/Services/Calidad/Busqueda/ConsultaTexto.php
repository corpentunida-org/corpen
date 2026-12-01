<?php

namespace App\Services\Calidad\Busqueda;

use App\Services\Calidad\DocumentoService;

/**
 * Interpreta lo que el usuario escribe en la caja de búsqueda:
 *   palabra      → opcional (suma relevancia)
 *   +palabra     → obligatoria
 *   -palabra     → excluir
 *   "frase exacta" (también con + o -)
 * Todo se normaliza igual que el índice (minúsculas, sin tildes), así que la búsqueda es
 * tolerante a tildes y mayúsculas.
 *
 * Restricciones de MySQL FULLTEXT (InnoDB) que se resuelven aquí:
 *  - Palabras de menos de 3 letras (innodb_ft_min_token_size) no están en el índice.
 *  - Una palabra vacía obligatoria (+de) hace que MySQL no devuelva NADA: se descarta.
 */
class ConsultaTexto
{
    public const MIN_LETRAS = 3;

    /** Lista de palabras vacías por defecto de InnoDB (INFORMATION_SCHEMA.INNODB_FT_DEFAULT_STOPWORD). */
    private const VACIAS = [
        'a', 'about', 'an', 'are', 'as', 'at', 'be', 'by', 'com', 'de', 'en', 'for', 'from', 'how', 'i',
        'in', 'is', 'it', 'la', 'of', 'on', 'or', 'that', 'the', 'this', 'to', 'was', 'what', 'when',
        'where', 'who', 'will', 'with', 'und', 'www',
    ];

    /** @var array<int, array{op: string, texto: string, frase: bool}> */
    public readonly array $terminos;

    public function __construct(public readonly string $original)
    {
        $this->terminos = $this->analizar($original);
    }

    public function vacia(): bool
    {
        return $this->terminos === [];
    }

    /** Términos que deben o pueden aparecer (no los excluidos). */
    public function positivos(): array
    {
        return array_values(array_filter($this->terminos, fn ($t) => $t['op'] !== '-'));
    }

    public function excluidos(): array
    {
        return array_values(array_filter($this->terminos, fn ($t) => $t['op'] === '-'));
    }

    /** Palabras sueltas (de frases y palabras) para resaltar en los fragmentos. */
    public function palabrasParaResaltar(): array
    {
        $palabras = [];
        foreach ($this->positivos() as $t) {
            foreach (explode(' ', $t['texto']) as $p) {
                if (mb_strlen($p) >= 2 && !in_array($p, self::VACIAS, true)) {
                    $palabras[] = $p;
                }
            }
        }

        return array_values(array_unique($palabras));
    }

    /** Frases completas (para resaltarlas juntas). */
    public function frases(): array
    {
        return array_values(array_map(fn ($t) => $t['texto'], array_filter($this->positivos(), fn ($t) => $t['frase'])));
    }

    /** Términos con + : cada uno debe aparecer en los metadatos O en el contenido. */
    public function requeridos(): array
    {
        return array_values(array_filter($this->terminos, fn ($t) => $t['op'] === '+'));
    }

    /**
     * Expresión AGAINST(... IN BOOLEAN MODE) con TODOS los términos positivos como opcionales,
     * o '' si ninguno es indexable. Sirve para encontrar candidatos y calcular relevancia; los
     * obligatorios se exigen aparte, término por término, porque uno puede estar en el título y
     * otro solo en el PDF (un MATCH con "+a +b" sobre una sola fuente no lo encontraría).
     */
    public function booleana(): string
    {
        $partes = [];
        foreach ($this->positivos() as $t) {
            if ($t['frase']) {
                $partes[] = '"' . $t['texto'] . '"';
            } elseif ($this->indexable($t['texto'])) {
                $partes[] = $t['texto'] . '*';
            }
        }

        return implode(' ', $partes);
    }

    /** Expresión booleana de UN término (obligatorio o excluido). '' si no es indexable. */
    public function booleanaDe(array $termino): string
    {
        if ($termino['frase']) {
            return '"' . $termino['texto'] . '"';
        }

        return $this->indexable($termino['texto']) ? $termino['texto'] . ($termino['op'] === '-' ? '' : '*') : '';
    }

    /** Términos positivos que el índice NO puede resolver (cortos): se buscan con LIKE. */
    public function noIndexables(): array
    {
        return array_values(array_filter($this->positivos(), fn ($t) => !$t['frase'] && !$this->indexable($t['texto'])
            && !in_array($t['texto'], self::VACIAS, true)));
    }

    private function indexable(string $palabra): bool
    {
        return mb_strlen($palabra) >= self::MIN_LETRAS && !in_array($palabra, self::VACIAS, true);
    }

    private function analizar(string $texto): array
    {
        $texto = mb_substr(trim($texto), 0, 200);
        preg_match_all('/([+-]?)"([^"]*)"|([+-]?)([^\s"]+)/u', $texto, $m, PREG_SET_ORDER);

        $terminos = [];
        foreach ($m as $g) {
            // Con PREG_SET_ORDER los grupos finales que no participan se omiten: sin grupo 4 = entre comillas.
            $esFrase = !array_key_exists(4, $g);
            $op = $esFrase ? $g[1] : $g[3];
            $crudo = $esFrase ? $g[2] : $g[4];

            // Normaliza y deja solo letras y números: "SIS-MAN" → "sis man" (frase), "Gestión" → "gestion".
            $limpio = trim(preg_replace('/[^a-z0-9]+/', ' ', DocumentoService::normalizar($crudo)) ?? '');
            if ($limpio === '') {
                continue;
            }
            $frase = $esFrase || str_contains($limpio, ' ');
            if (!$frase && $op === '+' && in_array($limpio, self::VACIAS, true)) {
                $op = '';   // "+de" anularía la búsqueda entera en MySQL
            }

            $terminos[] = ['op' => $op, 'texto' => $limpio, 'frase' => $frase];
            if (count($terminos) >= 12) {
                break;
            }
        }

        return $terminos;
    }
}
